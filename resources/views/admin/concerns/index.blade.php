@extends('layouts.app')

@section('title', 'Reports & Disputes')

@section('sidebar')
@include('admin.partials.sidebar')
@endsection

@section('content')
<div class="mb-4">
    <h2 class="fw-bold mb-1">Reports &amp; Disputes</h2>
    <p class="text-muted mb-0">Review concerns reported by organizers and performers.</p>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">Please review the form:</div>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="ph-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.concerns.index') }}" class="row g-3 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="reportSearch">Search</label>
            <input class="form-control ph-input" id="reportSearch" name="search" value="{{ $filters['search'] }}" placeholder="Subject, user, event, or details">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="reportType">Type</label>
            <select class="form-select ph-input" id="reportType" name="type">
                <option value="">All types</option>
                <option value="concern" @selected($filters['type'] === 'concern')>Concern</option>
                <option value="dispute" @selected($filters['type'] === 'dispute')>Dispute</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="reportStatus">Status</label>
            <select class="form-select ph-input" id="reportStatus" name="status">
                <option value="">All statuses</option>
                @foreach($filterStatuses as $reportStatus)
                    <option value="{{ $reportStatus }}" @selected($filters['status'] === $reportStatus)>
                        {{ $reportStatus === 'open' ? 'Open (Pending or Under Review)' : ucwords(str_replace('_', ' ', $reportStatus)) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="reportPriority">Priority</label>
            <select class="form-select ph-input" id="reportPriority" name="priority">
                <option value="">All priorities</option>
                @foreach(\App\Models\ConcernReport::PRIORITIES as $priority)
                    <option value="{{ $priority }}" @selected($filters['priority'] === $priority)>{{ ucfirst($priority) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="reportAssignee">Assigned admin</label>
            <select class="form-select ph-input" id="reportAssignee" name="assigned_admin_id">
                <option value="">All admins</option>
                @foreach($admins as $admin)
                    <option value="{{ $admin->id }}" @selected((string) $filters['assigned_admin_id'] === (string) $admin->id)>
                        {{ $admin->fullName() ?: $admin->username }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-12 d-flex justify-content-end gap-2">
            <a href="{{ route('admin.concerns.index') }}" class="btn btn-outline-secondary">Reset</a>
            <button type="submit" class="btn ph-btn-primary">Apply Filters</button>
        </div>
    </form>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="small text-muted">
        @if($reports->total() > 0)
            Showing {{ $reports->firstItem() }}–{{ $reports->lastItem() }} of {{ $reports->total() }} reports
        @else
            No reports to show
        @endif
    </span>
</div>

@forelse($reports as $report)
    @php
        $statusClass = match ($report->status) {
            'pending' => 'bg-warning text-dark',
            'under_review' => 'bg-info text-dark',
            'resolved' => 'bg-success',
            default => 'bg-secondary',
        };
        $priorityClass = match ($report->priority) {
            'urgent' => 'bg-danger',
            'high' => 'bg-warning text-dark',
            'low' => 'bg-light text-dark border',
            default => 'bg-primary',
        };
    @endphp
    <div class="ph-card p-4 mb-3">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
            <div>
                <span class="badge {{ $report->type === 'dispute' ? 'bg-danger' : 'bg-primary' }}">{{ ucfirst($report->type) }}</span>
                <span class="badge {{ $statusClass }}">{{ ucwords(str_replace('_', ' ', $report->status)) }}</span>
                <span class="badge {{ $priorityClass }}">{{ ucfirst($report->priority) }} priority</span>
                <h5 class="fw-semibold mt-2 mb-1">{{ $report->subject }}</h5>
                <div class="small text-muted">
                    Reported by {{ $report->reporter?->fullName() ?? 'Deleted user' }}
                    about {{ $report->reportedUser?->fullName() ?? 'Deleted user' }}
                    @if($report->booking)
                        · Booking: {{ $report->booking->event_name }}
                    @endif
                    · Submitted {{ $report->created_at->diffForHumans() }}
                    · Last updated {{ $report->updated_at->diffForHumans() }}
                </div>
                <div class="small text-muted mt-1">
                    Assigned to: {{ $report->assignedAdmin?->fullName() ?? 'Unassigned' }}
                </div>
            </div>
        </div>

        <p class="mb-3" style="white-space: pre-line;">{{ $report->details }}</p>

        @if($report->messages->isNotEmpty())
            <div class="border-top pt-3 mb-3">
                <h6 class="fw-semibold">Responses</h6>
                @foreach($report->messages as $message)
                    <div class="bg-light rounded-3 p-3 mb-2">
                        <div class="small text-muted mb-1">
                            {{ $message->sender?->fullName() ?? 'Deleted user' }}
                            · {{ $message->sender?->isAdmin() ? 'Admin' : 'Reporter' }}
                            · {{ $message->created_at->diffForHumans() }}
                        </div>
                        <div style="white-space: pre-line;">{{ $message->message }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.concerns.update', $report) }}" class="border-top pt-3">
            @csrf
            @method('PATCH')
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="reportStatus{{ $report->id }}">Status</label>
                    <select class="form-select ph-input" id="reportStatus{{ $report->id }}" name="status" required>
                        @foreach($statuses as $reportStatus)
                            <option value="{{ $reportStatus }}" @selected($report->status === $reportStatus)>{{ ucwords(str_replace('_', ' ', $reportStatus)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="reportPriority{{ $report->id }}">Priority</label>
                    <select class="form-select ph-input" id="reportPriority{{ $report->id }}" name="priority" required>
                        @foreach(\App\Models\ConcernReport::PRIORITIES as $priority)
                            <option value="{{ $priority }}" @selected($report->priority === $priority)>{{ ucfirst($priority) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reportAssignee{{ $report->id }}">Assign to admin</label>
                    <select class="form-select ph-input" id="reportAssignee{{ $report->id }}" name="assigned_admin_id">
                        <option value="">Unassigned</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->id }}" @selected((string) $report->assigned_admin_id === (string) $admin->id)>
                                {{ $admin->fullName() ?: $admin->username }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="reportResponse{{ $report->id }}">Admin response (visible to reporter)</label>
                    <textarea class="form-control ph-input" id="reportResponse{{ $report->id }}" name="admin_response" rows="2" maxlength="5000">{{ $report->admin_response }}</textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sm ph-btn-primary">Save Review</button>
                </div>
            </div>
        </form>
    </div>
@empty
    <div class="ph-card p-5 text-center text-muted">
        <i class="fas fa-inbox d-block fs-3 mb-2" aria-hidden="true"></i>
        <p class="mb-2">{{ $emptyMessage }}</p>
        @if(collect($filters)->contains(fn ($value) => $value !== ''))
            <a href="{{ route('admin.concerns.index') }}" class="btn btn-sm btn-outline-primary">Clear filters</a>
        @endif
    </div>
@endforelse

<div class="mt-4">
    {{ $reports->links() }}
</div>
@endsection
