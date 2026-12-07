<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConcernReport;
use App\Models\ConcernReportMessage;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConcernReportController extends Controller
{
    public function index(Request $request): View
    {
        $types = [ConcernReport::TYPE_CONCERN, ConcernReport::TYPE_DISPUTE];
        $statuses = [
            ConcernReport::STATUS_PENDING,
            ConcernReport::STATUS_UNDER_REVIEW,
            ConcernReport::STATUS_RESOLVED,
            ConcernReport::STATUS_DISMISSED,
        ];
        $filterStatuses = [
            'open',
            ...$statuses,
        ];
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', Rule::in($types)],
            'status' => ['nullable', Rule::in($filterStatuses)],
            'priority' => ['nullable', Rule::in(ConcernReport::PRIORITIES)],
            'assigned_admin_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_ADMIN)),
            ],
        ]);
        $filters = array_map(fn ($value) => $value ?? '', array_merge([
            'search' => '',
            'type' => '',
            'status' => '',
            'priority' => '',
            'assigned_admin_id' => '',
        ], $filters));
        $searchTerms = array_filter(preg_split('/\s+/', strtolower(trim($filters['search']))) ?: []);

        $reports = ConcernReport::query()
            ->with(['reporter', 'reportedUser', 'booking', 'assignedAdmin', 'messages.sender'])
            ->when($searchTerms !== [], function ($query) use ($searchTerms): void {
                foreach ($searchTerms as $term) {
                    $pattern = '%'.$term.'%';
                    $query->where(function ($query) use ($pattern): void {
                        $query->whereRaw('LOWER(subject) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(details) LIKE ?', [$pattern])
                            ->orWhereHas('reporter', function ($reporter) use ($pattern): void {
                                $reporter->whereRaw('LOWER(first_name) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$pattern]);
                            })
                            ->orWhereHas('reportedUser', function ($reportedUser) use ($pattern): void {
                                $reportedUser->whereRaw('LOWER(first_name) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$pattern]);
                            })
                            ->orWhereHas('booking', fn ($booking) => $booking->whereRaw('LOWER(event_name) LIKE ?', [$pattern]));
                    });
                }
            })
            ->when($filters['type'] !== '', fn ($query) => $query->where('type', $filters['type']))
            ->when($filters['status'] === 'open', fn ($query) => $query->whereIn('status', [
                ConcernReport::STATUS_PENDING,
                ConcernReport::STATUS_UNDER_REVIEW,
            ]))
            ->when($filters['status'] !== '' && $filters['status'] !== 'open', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['priority'] !== '', fn ($query) => $query->where('priority', $filters['priority']))
            ->when($filters['assigned_admin_id'] !== '', fn ($query) => $query->where('assigned_admin_id', $filters['assigned_admin_id']))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $admins = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'username']);
        $hasFilters = collect($filters)->contains(fn ($value) => $value !== '');
        $emptyMessage = $hasFilters
            ? 'No reports match your search and filters.'
            : 'No concerns or disputes have been reported yet.';

        return view('admin.concerns.index', compact('reports', 'filters', 'statuses', 'filterStatuses', 'admins', 'emptyMessage'));
    }

    public function update(Request $request, ConcernReport $concernReport): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    ConcernReport::STATUS_PENDING,
                    ConcernReport::STATUS_UNDER_REVIEW,
                    ConcernReport::STATUS_RESOLVED,
                    ConcernReport::STATUS_DISMISSED,
                ]),
            ],
            'priority' => ['required', Rule::in(ConcernReport::PRIORITIES)],
            'assigned_admin_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_ADMIN)),
            ],
            'admin_response' => ['nullable', 'string', 'max:5000'],
        ]);

        $statusChanged = $concernReport->status !== $validated['status'];
        $responseChanged = $concernReport->admin_response !== ($validated['admin_response'] ?? null);

        $concernReport->update([
            ...$validated,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => in_array($validated['status'], [
                ConcernReport::STATUS_RESOLVED,
                ConcernReport::STATUS_DISMISSED,
            ], true) ? now() : null,
        ]);

        if ($responseChanged && filled($validated['admin_response'] ?? null)) {
            ConcernReportMessage::query()->create([
                'concern_report_id' => $concernReport->id,
                'sender_id' => Auth::id(),
                'message' => $validated['admin_response'],
            ]);
        }

        if (($statusChanged || ($responseChanged && filled($validated['admin_response'] ?? null))) && $concernReport->reporter) {
            $booking = $concernReport->booking;
            $link = null;

            if ($booking) {
                $link = $concernReport->reporter->isOrganizer()
                    ? route('organizer.bookings.show', $booking)
                    : route('performer.bookings.show', $booking);
            }

            $message = $statusChanged
                ? 'Your '.ucfirst($concernReport->type).' report is now '.str_replace('_', ' ', $concernReport->status).'.'
                : 'An admin responded to your '.ucfirst($concernReport->type).' report.';

            Notification::send(
                $concernReport->reporter,
                'concern_report',
                'Your report was updated',
                $message,
                $link
            );
        }

        return back()->with('success', 'Report updated successfully.');
    }
}
