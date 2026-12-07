<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ConcernReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConcernReportController extends Controller
{
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $reporter = Auth::user();

        if ($reporter->isOrganizer() && $booking->organizer_id === $reporter->id) {
            $reportedUserId = $booking->performer_id;
        } elseif ($reporter->isPerformer() && $booking->performer_id === $reporter->id) {
            $reportedUserId = $booking->organizer_id;
        } else {
            abort(403);
        }

        $hasOpenReport = ConcernReport::query()
            ->where('booking_id', $booking->id)
            ->where('reporter_id', $reporter->id)
            ->whereIn('status', [
                ConcernReport::STATUS_PENDING,
                ConcernReport::STATUS_UNDER_REVIEW,
            ])
            ->exists();

        if ($hasOpenReport) {
            return back()->with('warning', 'You already have an open report for this booking.');
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in([ConcernReport::TYPE_CONCERN, ConcernReport::TYPE_DISPUTE])],
            'subject' => ['required', 'string', 'max:160'],
            'details' => ['required', 'string', 'max:5000'],
        ]);

        $report = ConcernReport::query()->create([
            ...$validated,
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUserId,
            'booking_id' => $booking->id,
        ]);

        $title = $report->type === ConcernReport::TYPE_DISPUTE
            ? 'New Dispute Report'
            : 'New Concern Report';

        foreach (User::query()->where('role', User::ROLE_ADMIN)->get() as $admin) {
            Notification::send(
                $admin,
                'concern_report',
                $title,
                $reporter->fullName().' submitted "'.$report->subject.'".',
                route('admin.concerns.index', ['search' => $report->subject])
            );
        }

        return back()->with('success', 'Your report has been sent to the PerformHub team.');
    }

    public function reply(Request $request, Booking $booking, ConcernReport $concernReport): RedirectResponse
    {
        abort_unless(
            $concernReport->booking_id === $booking->id
                && $concernReport->reporter_id === Auth::id(),
            403
        );

        if (! in_array($concernReport->status, [
            ConcernReport::STATUS_PENDING,
            ConcernReport::STATUS_UNDER_REVIEW,
        ], true)) {
            return back()->with('warning', 'This report is closed and can no longer receive responses.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $concernReport->messages()->create([
            'sender_id' => Auth::id(),
            'message' => $validated['message'],
        ]);
        $concernReport->touch();

        $assignedAdmin = $concernReport->assignedAdmin;
        $admins = $assignedAdmin && $assignedAdmin->isAdmin()
            ? collect([$assignedAdmin])
            : User::query()->where('role', User::ROLE_ADMIN)->get();

        foreach ($admins as $admin) {
            Notification::send(
                $admin,
                'concern_report',
                'New Response to Report',
                Auth::user()->fullName().' responded to "'.$concernReport->subject.'".',
                route('admin.concerns.index', ['search' => $concernReport->subject])
            );
        }

        return back()->with('success', 'Your response has been sent to the admin team.');
    }
}
