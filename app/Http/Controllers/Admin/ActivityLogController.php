<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date'],
            'to' => array_merge(['nullable', 'date'], $request->filled('from') ? ['after_or_equal:from'] : []),
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'role' => ['nullable', Rule::in([User::ROLE_ADMIN, User::ROLE_ORGANIZER, User::ROLE_PERFORMER])],
            'action' => ['nullable', Rule::in(ActivityLog::ACTIONS)],
        ]);
        $filters = array_map(fn ($value) => $value ?? '', array_merge([
            'search' => '',
            'from' => '',
            'to' => '',
            'user_id' => '',
            'role' => '',
            'action' => '',
        ], $filters));

        $query = ActivityLog::query()
            ->with('actor')
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $search = '%'.strtolower($filters['search']).'%';
                $query->where(function ($query) use ($search): void {
                    $query->whereRaw('LOWER(actor_name) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$search]);
                });
            })
            ->when($filters['from'] !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->when($filters['user_id'] !== '', fn ($query) => $query->where('actor_id', $filters['user_id']))
            ->when($filters['role'] !== '', fn ($query) => $query->whereHas('actor', fn ($actor) => $actor->where('role', $filters['role'])))
            ->when($filters['action'] !== '', fn ($query) => $query->where('action', $filters['action']));

        $activities = $query
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $users = User::query()
            ->whereIn('id', ActivityLog::query()->whereNotNull('actor_id')->select('actor_id'))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'username', 'role']);
        $hasFilters = collect($filters)->contains(fn ($value) => $value !== '');
        $emptyMessage = $hasFilters
            ? 'No activities match your search and filters.'
            : 'No activity has been recorded yet.';

        return view('admin.activity.index', compact('activities', 'filters', 'users', 'emptyMessage'));
    }
}
