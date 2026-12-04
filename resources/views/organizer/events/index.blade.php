@extends('layouts.app')

@section('title', 'My Events')

@section('sidebar')
    @include('organizer.partials.sidebar')
@endsection

@section('content')

<div class="organizer-events-header mb-4">
    <div>
        <h2 class="fw-bold mb-1">Events</h2>
        <p class="text-muted mb-0">Manage all of your events in one place.</p>
    </div>

    @if(! auth()->user()->hasLimitedAccess())
        <a href="{{ route('organizer.events.create') }}" class="btn ph-btn-primary">
            <i class="fas fa-plus me-2"></i>
            Create Event
        </a>
    @endif
</div>

<div class="organizer-event-filters mb-4" aria-label="Filter events">
    @php
        $selectedFilter = request('status');
    @endphp
    <a href="{{ route('organizer.events.index') }}" class="organizer-event-filter @if(! $selectedFilter) organizer-event-filter--active @endif">All</a>
    <a href="{{ route('organizer.events.index', ['status' => 'open']) }}" class="organizer-event-filter @if($selectedFilter === 'open') organizer-event-filter--active @endif">Open</a>
    <a href="{{ route('organizer.events.index', ['status' => 'ended']) }}" class="organizer-event-filter @if($selectedFilter === 'ended') organizer-event-filter--active @endif">Ended</a>
    <a href="{{ route('organizer.events.index', ['status' => 'completed']) }}" class="organizer-event-filter @if($selectedFilter === 'completed') organizer-event-filter--active @endif">Completed</a>
    <a href="{{ route('organizer.events.index', ['status' => 'cancelled']) }}" class="organizer-event-filter @if($selectedFilter === 'cancelled') organizer-event-filter--active @endif">Cancelled</a>
</div>

@if($events->isEmpty())
    <div class="organizer-events-empty">
        <i class="fas fa-calendar-plus"></i>
        <h5>No events found</h5>
        <p>Create an event or choose a different status filter.</p>
    </div>
@else
    <div class="row g-4 organizer-events-grid">
        @foreach($events as $event)
            <div class="col-lg-6 d-flex">
                @php
                    $statusClass = 'organizer-event-status--default';

                    if (strtolower($event->status) === 'open') {
                        $statusClass = 'organizer-event-status--open';
                    } elseif (strtolower($event->status) === 'completed') {
                        $statusClass = 'organizer-event-status--completed';
                    } elseif (strtolower($event->status) === 'ended') {
                        $statusClass = 'organizer-event-status--ended';
                    } elseif (strtolower($event->status) === 'cancelled') {
                        $statusClass = 'organizer-event-status--cancelled';
                    }
                @endphp

                @php
                    $status = strtolower($event->status);
                    $hasParticipants = $event->applications_exists || $event->bookings_exists;
                    $hasEventMedia = $event->photos->isNotEmpty();

                    if (! $hasEventMedia && $event->coverPhotoUrl()) {
                        $hasEventMedia = true;
                    }

                    $canDeleteEvent = $status === 'cancelled'
                        || (! $hasParticipants && ($status === 'ended' || ($status === 'open' && ! $event->hasStarted())));
                @endphp

                <article class="ph-card organizer-event-card overflow-hidden h-100 w-100">
                    @if($event->photos->count() > 1)
                        @php
                            $firstMedia = $event->photos->first();
                            $moreMediaCount = $event->photos->count() - 1;
                        @endphp
                        <a href="{{ route('organizer.events.show', $event) }}" class="organizer-event-media-preview" aria-label="View all media for {{ $event->title }}">
                            <div class="organizer-event-media-main">
                                @if($firstMedia->isVideo())
                                    <video muted preload="none"><source src="{{ $firstMedia->fileUrl() }}"></video>
                                @else
                                    <img src="{{ $firstMedia->previewUrl() }}" alt="{{ $event->title }}" loading="lazy" decoding="async">
                                @endif
                            </div>
                            <div class="organizer-event-media-more">
                                <strong>+{{ $moreMediaCount }}</strong>
                                <span>more</span>
                            </div>
                        </a>
                    @elseif($event->photos->count() === 1)
                        <div class="organizer-event-cover">
                            @if($event->photos->first()->isVideo())
                                <video controls preload="none"><source src="{{ $event->photos->first()->fileUrl() }}"></video>
                            @else
                                <img src="{{ $event->photos->first()->previewUrl() }}" alt="{{ $event->title }}" loading="lazy" decoding="async">
                            @endif
                        </div>
                    @elseif($event->coverPhotoUrl())
                        <div class="organizer-event-cover">
                            <img src="{{ $event->coverPhotoPreviewUrl() }}" alt="{{ $event->title }}" loading="lazy" decoding="async">
                        </div>
                    @else
                        <div class="organizer-event-cover organizer-event-cover--empty">
                            <i class="fas fa-image" aria-hidden="true"></i>
                            <span class="text-muted">No Event Photo</span>
                        </div>
                    @endif

                    <div class="organizer-event-card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                            <h5 class="event-card-title mb-0">{{ $event->title }}</h5>
                            <span class="organizer-event-status {{ $statusClass }}">{{ ucfirst($event->status) }}</span>
                        </div>

                        @if($event->description)
                            <p class="organizer-event-description">{{ $event->description }}</p>
                        @endif

                        <div class="organizer-event-meta">
                            <p>
                                <i class="fas fa-calendar"></i>
                                {{ $event->dateRangeLabel() }}
                            </p>
                            <p>
                                <i class="fas fa-map-marker-alt"></i>
                                {{ $event->venue }}
                            </p>
                        </div>

                        <div class="organizer-event-actions">
                            <a href="{{ route('organizer.events.show', $event) }}" class="btn ph-btn-primary btn-sm organizer-action-button">View Event</a>
                            @if(! auth()->user()->hasLimitedAccess() && strtolower($event->status) === 'open' && ! $event->hasStarted())
                                <a href="{{ route('organizer.events.edit', $event) }}" class="btn btn-sm organizer-action-button organizer-edit-action">Edit</a>
                            @endif
                            @if(! auth()->user()->hasLimitedAccess() && $canDeleteEvent)
                                <form method="POST" action="{{ route('organizer.events.destroy', $event) }}" class="delete-event-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm ph-btn-danger organizer-action-button">Delete</button>
                                </form>
                            @endif
                            @if(strtolower($event->status) === 'open' && $event->hasStarted())
                                <span class="organizer-event-applications-closed">Applications Closed</span>
                            @endif
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>

    @if($events->hasPages())
        <div class="organizer-event-pagination mt-4">
            {{ $events->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endif

<!-- Delete Event Modal -->
<div class="modal fade" id="deleteEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    Delete Event
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">

                <p class="mb-0">
                    Are you sure you want to permanently delete this event?
                </p>

                <small class="text-muted">
                    This action cannot be undone.
                </small>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn ph-btn-outline"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="button"
                        id="confirmDeleteBtn"
                        class="btn ph-btn-danger">
                    Delete
                </button>

            </div>

        </div>

    </div>
</div>

<script data-turbo-eval="always">
document.addEventListener('organizer:page-ready', function () {
(function () {

    let currentForm = null;

    const modal = new bootstrap.Modal(document.getElementById('deleteEventModal'));

    document.querySelectorAll('.delete-event-form').forEach(function(form){

        form.addEventListener('submit', function(e){

            e.preventDefault();
            currentForm = form;
            modal.show();

        });

    });

    document.getElementById('confirmDeleteBtn')
        .addEventListener('click', function(){

            if(currentForm){
                currentForm.submit();
            }

        });

})();
}, { once: true });

</script>

@endsection
