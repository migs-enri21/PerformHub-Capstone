@extends('layouts.app')

@section('title', 'Organizer Dashboard')

@section('sidebar')
@include('organizer.partials.sidebar')
@endsection

@section('content')
@include('partials.onboarding-banner')

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h2 class="fw-bold mb-1">Home</h2>
        <p class="text-muted mb-0">Manage your events and discover talent.</p>
    </div>
    <a href="{{ route('organizer.events.create') }}" class="btn ph-btn-primary"><i class="fas fa-plus me-2"></i>Create Event</a>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="org-panel mb-4">
            <h5 class="fw-bold mb-3">Quick Overview</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <a href="{{ route('organizer.events.index') }}" class="org-stat">
                        <i class="fas fa-calendar-plus"></i>
                        <div><strong>{{ $openEvents->count() }}</strong><small>Open Events</small></div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('organizer.events.index') }}" class="org-stat">
                        <i class="fas fa-clock"></i>
                        <div><strong>{{ $pendingBookings }}</strong><small>Pending Bookings</small></div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('organizer.events.index') }}" class="org-stat">
                        <i class="fas fa-check-circle"></i>
                        <div><strong>{{ $activeBookings }}</strong><small>Accepted Bookings</small></div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('organizer.cancellation-requests.index') }}" class="org-stat">
                        <i class="fas fa-ban"></i>
                        <div><strong>{{ $cancelRequests }}</strong><small>Cancel Requests</small></div>
                    </a>
                </div>
            </div>
        </div>

        <turbo-frame id="organizer-suggested-performers" src="{{ route('organizer.dashboard.suggestions') }}" loading="lazy">
            <div class="org-panel text-center text-muted mb-4">
                Loading performer suggestions...
            </div>
        </turbo-frame>

        <turbo-frame id="organizer-activity-feed" src="{{ route('organizer.dashboard.activity') }}" loading="lazy">
            <section class="org-panel text-center text-muted mb-4">
                Loading recent activity...
            </section>
        </turbo-frame>
    </div>

    <aside class="col-xl-4">
        <div class="org-right-column">
            <div class="org-panel mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Up Next</h6>
                    <a href="{{ route('organizer.events.index') }}" class="small">See all</a>
                </div>

                @if($openEvents->isNotEmpty())
                    @php($nextEvent = $openEvents->first())
                    <a href="{{ route('organizer.events.show', $nextEvent) }}" class="org-list-item">
                        <span class="org-event-date">{{ \Illuminate\Support\Carbon::parse($nextEvent->event_date)->format('d M') }}</span>
                        <div>
                            <strong>{{ $nextEvent->title }}</strong>
                            <small class="text-muted d-block">{{ $nextEvent->venue }}</small>
                        </div>
                    </a>
                @else
                    <p class="text-muted small mb-0">No open events yet.</p>
                @endif
            </div>

            <div class="org-panel mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">Notifications</h6>
                    <a href="{{ route('notifications.index') }}" class="small">See all</a>
                </div>

                @forelse($recentNotifications as $notification)
                    @if($notification->link)
                        <a href="{{ $notification->link }}" class="org-list-item">
                    @else
                        <a href="{{ route('notifications.index') }}" class="org-list-item">
                    @endif
                            <i class="fas fa-bell text-primary"></i>
                            <div>
                                <strong>{{ $notification->title }}</strong>
                                <small class="text-muted d-block">{{ $notification->message }}</small>
                            </div>
                        </a>
                @empty
                    <p class="text-muted small mb-0">No new notifications.</p>
                @endforelse
            </div>
        </div>
    </aside>
</div>
@endsection
