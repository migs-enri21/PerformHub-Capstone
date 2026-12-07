@extends('layouts.app')

@section('title', 'Activity Logs')

@section('sidebar')
@include('admin.partials.sidebar')
@endsection

@section('content')
<div class="mb-4">
    <h2 class="fw-bold mb-1">Activity Logs</h2>
    <p class="text-muted mb-0">A record of actions performed across PerformHub.</p>
</div>

<div class="ph-card p-4">
    <form method="GET" action="{{ route('admin.activity.index') }}" class="row g-3 align-items-end mb-4">
        <div class="col-lg-4">
            <label class="form-label" for="activitySearch">Search</label>
            <input class="form-control ph-input" id="activitySearch" name="search" value="{{ $filters['search'] }}" placeholder="Search users or activity">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="activityFrom">From</label>
            <input class="form-control ph-input" type="date" id="activityFrom" name="from" value="{{ $filters['from'] }}">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="activityTo">To</label>
            <input class="form-control ph-input" type="date" id="activityTo" name="to" value="{{ $filters['to'] }}">
        </div>
        <div class="col-md-4 col-lg-2">
            <label class="form-label" for="activityUser">User</label>
            <select class="form-select ph-input" id="activityUser" name="user_id">
                <option value="">All users</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected((string) $filters['user_id'] === (string) $user->id)>
                        {{ $user->fullName() ?: $user->username }} ({{ ucfirst($user->role) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 col-lg-2">
            <label class="form-label" for="activityRole">Role</label>
            <select class="form-select ph-input" id="activityRole" name="role">
                <option value="">All roles</option>
                @foreach(['admin', 'organizer', 'performer'] as $role)
                    <option value="{{ $role }}" @selected($filters['role'] === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 col-lg-2">
            <label class="form-label" for="activityAction">Action</label>
            <select class="form-select ph-input" id="activityAction" name="action">
                <option value="">All actions</option>
                @foreach(\App\Models\ActivityLog::ACTIONS as $action)
                    <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ ucfirst($action) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 d-flex justify-content-end gap-2">
            <a href="{{ route('admin.activity.index') }}" class="btn btn-outline-secondary">Reset</a>
            <button type="submit" class="btn ph-btn-primary">Apply Filters</button>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-muted">
            @if($activities->total() > 0)
                Showing {{ $activities->firstItem() }}–{{ $activities->lastItem() }} of {{ $activities->total() }} activities
            @else
                No activities to show
            @endif
        </span>
    </div>

    @include('admin.partials.activity-list', ['activities' => $activities, 'emptyMessage' => $emptyMessage])

    <div class="mt-4">
        {{ $activities->links() }}
    </div>
</div>
@endsection
