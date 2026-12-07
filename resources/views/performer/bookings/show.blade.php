@extends('layouts.app')

@section('title', $booking->event_name)

@section('sidebar')
@include('performer.partials.sidebar')
@endsection

@section('content')
@php
    $backUrl = request('from') === 'notifications'
        ? route('notifications.index')
        : route('performer.bookings.index');
@endphp

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h2 class="fw-bold mb-1">{{ $booking->event_name }}</h2>
        <span class="badge {{ $booking->statusBadgeClass() }}">{{ $booking->statusLabel() }}</span>
    </div>
    <a href="{{ $backUrl }}" class="btn ph-btn-outline btn-sm">Back</a>
</div>

@if($booking->status === 'pending')
    <div class="ph-card p-4 mb-4">
        <h5 class="fw-semibold mb-3">Respond to Booking</h5>
        @if($booking->eventHasStarted())
            <p class="text-muted mb-0">This event has started, so this booking can no longer be accepted or declined.</p>
        @else
        @if($dayConflict)
            <div class="alert alert-warning small mb-3">
                You already have <strong>{{ $dayConflict->event_name }}</strong> on
                {{ $booking->assignmentDateRangeLabel() }}. PerformHub allows <strong>1 event per day</strong>,
                so this request cannot be accepted. Decline it, or free that date first.
            </div>
        @endif
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('performer.bookings.accept', $booking) }}">
                @csrf
                <button class="btn ph-btn-primary booking-respond-btn" @disabled($dayConflict)>Accept Booking</button>
            </form>
            <form method="POST" action="{{ route('performer.bookings.reject', $booking) }}">
                @csrf
                <button class="btn ph-btn-danger booking-respond-btn">Decline</button>
            </form>
        </div>
        @endif
    </div>
@endif

<div class="ph-card p-4 mb-4">
    <h5 class="fw-semibold mb-3">Event Details</h5>
    @if($booking->assignmentDateRangeLabel() !== $booking->dateRangeLabel())
        <p>
            <strong>Event Dates:</strong>
            {{ $booking->dateRangeLabel() }}
        </p>
        <p>
            <strong>Your Assignment:</strong>
            {{ $booking->assignmentDateRangeLabel() }}
            @if($booking->event_time)
                at {{ \Carbon\Carbon::parse($booking->event_time)->format('g:i A') }}
            @endif
        </p>
    @else
        <p>
            <strong>Dates:</strong>
            {{ $booking->dateRangeLabel() }}
            @if($booking->event_time)
                at {{ \Carbon\Carbon::parse($booking->event_time)->format('g:i A') }}
            @endif
        </p>
    @endif
    <p><strong>Venue:</strong> {{ $booking->venue ?? 'TBD' }}</p>
    @if($booking->budget !== null)
        <p><strong>Budget Offer:</strong> ₱{{ number_format((float) $booking->budget, 2) }}</p>
    @endif
    <p><strong>Requirements:</strong> {{ $booking->requirements ?? 'None specified' }}</p>
    @if(filled($booking->notes))
        <p><strong>Notes from organizer:</strong> {{ $booking->notes }}</p>
    @endif
    <p class="mb-0">
        <strong>Organizer:</strong>
        {{ $booking->organizer->organizerProfile?->organization_name ?? $booking->organizer->name }}
    </p>
</div>

@if(in_array($booking->status, ['accepted', 'completed'], true))
    <div class="ph-card p-4">
        <h5 class="fw-semibold mb-1">Contract</h5>

        @if($booking->hasContract())
            @if($booking->hasSignedContract())
                <p class="text-success small mb-2">Your signed contract is complete.</p>
                <a href="{{ $booking->signedContractUrl() }}" target="_blank" class="btn ph-btn-outline btn-sm">View Signed Contract</a>
            @elseif($booking->signwell_document_id)
                <p class="text-muted small mb-3">The organizer uploaded a contract for electronic signature. Sign it here in PerformHub.</p>
                <a href="{{ $booking->contractUrl() }}" target="_blank" class="btn ph-btn-outline btn-sm mb-3">View Contract</a>

                @if($booking->isSignWellCompleted())
                    <p class="text-success small mb-2">Your electronic signature is complete.</p>
                @else
                    <p class="text-primary small mb-2">SignWell status: {{ ucfirst($booking->signwell_status) }}</p>
                    @if($booking->status === 'accepted' && ! $booking->eventHasStarted())
                        <a href="{{ route('performer.bookings.sign', $booking) }}" class="btn ph-btn-primary btn-sm">Sign Contract</a>
                    @endif
                @endif
            @else
                <p class="text-muted small mb-3">The organizer uploaded a contract, but it is not ready for electronic signature yet.</p>
                <a href="{{ $booking->contractUrl() }}" target="_blank" class="btn ph-btn-outline btn-sm mb-3">Download Contract</a>
            @endif
        @else
            <p class="text-muted small mb-0">
                @if($booking->cameFromApplication())
                    The organizer accepted your application. Wait for them to prepare the contract for electronic signature.
                @else
                    Wait for the organizer to upload the contract for electronic signature.
                @endif
            </p>
        @endif
        
     {{--   <a href="{{ route('performer.availability.index') }}" class="btn ph-btn-outline btn-sm" >  
        <i class="fas fa-calendar me-1"></i> View on calendar</a> --}}
        

        @if($booking->canRequestCancel())
            <div class="border-top pt-3 mt-3">
                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelBookingModal">
                    Request cancel
                </button>
            </div>
        @elseif($booking->hasCancelRequest())
            <div class="border-top pt-3 mt-3">
                <span class="badge ph-badge ph-badge-action">Cancel pending</span>
            </div>
        @endif
    </div>
@endif

@if($booking->canRequestCancel())
    <div class="modal fade" id="cancelBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('performer.bookings.cancel-request', $booking) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Request cancel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">The organizer must approve this. This booking stays booked until they do.</p>
                   {{-- <p class= "mb-2">
                        <strong>{{ $booking->event_name }}</strong> <br>
                        <span class= "text-muted small">{{ $booking->dateRangeLabel() }}</span>
                    </p>--}}
                    <label class="form-label" for="cancel_reason">Reason</label>
                    <textarea name="cancel_reason" id="cancel_reason" class="form-control ph-input" rows="3" required maxlength="500" placeholder="Why do you need to cancel?"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger">Send Request</button>
                </div>
            </form>
        </div>
    </div>
@endif
@include('partials.booking-concern-report', ['booking' => $booking, 'myConcernReports' => $myConcernReports])
@endsection
