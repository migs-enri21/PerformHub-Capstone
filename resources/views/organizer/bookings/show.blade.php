@extends('layouts.app')

@section('title', $booking->event_name)

@section('sidebar')
@include('organizer.partials.sidebar')
@endsection

@section('content')
@php
    $performerName = $booking->performer->name;
    $performerProfile = $booking->performer->performerProfile;

    if ($performerProfile && $performerProfile->stage_name) {
        $performerName = $performerProfile->stage_name;
    }

    $venue = 'TBD';
    $requirements = 'None';

    if ($booking->venue) {
        $venue = $booking->venue;
    }

    if ($booking->requirements) {
        $requirements = $booking->requirements;
    }

@endphp

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h2 class="fw-bold mb-1">{{ $booking->event_name }}</h2>
        <span class="badge {{ $booking->statusBadgeClass() }}">{{ $booking->statusLabel() }}</span>
    </div>
    <a href="{{ route('organizer.events.index') }}" class="btn ph-btn-outline btn-sm">Back to Events</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="ph-card p-4 mb-4">
            <p><strong>Performer:</strong> {{ $performerName }}</p>
            <p><strong>Event Dates:</strong> {{ $booking->dateRangeLabel() }}</p>
            @if($booking->assignmentDateRangeLabel() !== $booking->dateRangeLabel())
                <p><strong>Performer Assignment:</strong> {{ $booking->assignmentDateRangeLabel() }}</p>
            @endif
            <p><strong>Venue:</strong> {{ $venue }}</p>
            <p><strong>Requirements:</strong> {{ $requirements }}</p>
            @if(filled($booking->notes))
                <p class="mb-0"><strong>Notes for performer:</strong> {{ $booking->notes }}</p>
            @else
                <p class="mb-0 text-muted"><strong>Notes for performer:</strong> None</p>
            @endif
        </div>

        @if($booking->status === 'expired')
            <div class="alert alert-secondary mb-4">
                This booking expired because the event ended before the booking was confirmed.
            </div>
        @endif

        <div class="ph-card p-4">
            <h5 class="fw-semibold mb-1">Contract Management</h5>
            <p class="text-muted small mb-3">Upload the contract, then send it to the performer for electronic signature.</p>

            @if($booking->hasContract())
                <a href="{{ $booking->contractUrl() }}" target="_blank" class="btn ph-btn-outline btn-sm mb-3">View Organizer Contract</a>
            @endif

            @if($booking->signwell_document_id)
                <div class="border-top pt-3">
                    <h6 class="fw-semibold mb-2">SignWell E-Signature</h6>
                    <p class="small mb-2">The contract is ready for the performer to sign inside PerformHub.</p>
                    <p class="small mb-3"><strong>Current status:</strong> {{ ucfirst($booking->signwell_status) }}</p>
                    <form method="POST" action="{{ route('organizer.bookings.signwell.sync', $booking) }}">
                        @csrf
                        <button class="btn ph-btn-outline btn-sm">Check SignWell Status</button>
                    </form>
                </div>
            @else
                @if(in_array($booking->status, ['pending', 'accepted'], true) && ! $booking->eventHasStarted())
                <form method="POST" action="{{ route('organizer.bookings.contract', $booking) }}" enctype="multipart/form-data" class="border-top pt-3">
                    @csrf
                    @if($booking->hasContract())
                        <input type="file" name="contract" class="form-control ph-input mb-2">
                    @else
                        <input type="file" name="contract" class="form-control ph-input mb-2">
                    @endif
                    <small class="text-muted d-block mb-2">PDF only. Maximum 10 MB.</small>
                    @error('contract')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    @if($booking->hasContract())
                        <button class="btn ph-btn-primary btn-sm">Replace Contract</button>
                    @else
                        <button class="btn ph-btn-primary btn-sm">Upload Contract</button>
                    @endif
                </form>

                @if($booking->status === 'accepted' && $booking->hasContract())
                    @if(filled(config('services.signwell.api_key')))
                        <form method="POST" action="{{ route('organizer.bookings.signwell.send', $booking) }}" class="mt-2">
                            @csrf
                            <button class="btn ph-btn-outline btn-sm">Prepare Existing Contract for E-Signature</button>
                        </form>
                    @else
                        <p class="text-muted small mt-2 mb-0">SignWell must be configured before this contract can be prepared for e-signature.</p>
                    @endif
                @endif
                @endif
            @endif

            <hr>

            <h6 class="fw-semibold mb-2">Signed Contract from Performer</h6>
            @if($booking->hasSignedContract())
                <p class="text-success small mb-2">
                    The signed copy is ready.
                    @if($booking->signed_contract_uploaded_at)
                        Uploaded on {{ $booking->signed_contract_uploaded_at->format('M d, Y g:i A') }}.
                    @endif
                </p>
                <a href="{{ $booking->signedContractUrl() }}" target="_blank" class="btn ph-btn-outline btn-sm">View Signed Contract</a>
            @elseif($booking->isSignWellCompleted())
                <p class="text-success small mb-0">The performer finished signing in SignWell. The signed PDF will appear here after the next status check.</p>
            @else
                @if($booking->signwell_document_id)
                    <p class="text-muted small mb-0">Waiting for the performer to complete the SignWell signature.</p>
                @else
                    <p class="text-muted small mb-0">Waiting for the organizer to prepare this contract for e-signature.</p>
                @endif
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        @if($booking->hasCancelRequest())
            <div class="ph-card p-4 mb-4">
                <h5 class="fw-semibold mb-2">Cancellation Request</h5>
                <p class="small mb-3"><strong>Reason:</strong> {{ $booking->cancel_reason }}</p>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('organizer.bookings.cancel.approve', $booking) }}" class="flex-grow-1">
                        @csrf
                        <button class="btn ph-btn-danger w-100">Approve Cancellation</button>
                    </form>
                    <form method="POST" action="{{ route('organizer.bookings.cancel.decline', $booking) }}" class="flex-grow-1">
                        @csrf
                        <button class="btn organizer-action-button organizer-edit-action w-100">Decline</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="ph-card p-4 mb-4">
            <h5 class="fw-semibold mb-3">Booking Progress</h5>
            <p><span class="badge bg-success">Done</span> Booking Request Sent</p>
            <p>
                @if(in_array($booking->status, ['accepted', 'completed', 'finished', 'cancelled', 'expired']))
                    <span class="badge bg-success">Done</span>
                @else
                    <span class="badge bg-secondary">Pending</span>
                @endif
                Performer Accepted
            </p>
            <p>
                @if($booking->hasContract())
                    <span class="badge bg-success">Done</span>
                @else
                    <span class="badge bg-secondary">Pending</span>
                @endif
                Contract Uploaded
            </p>
            <p>
                @if($booking->isSigned())
                    <span class="badge bg-success">Done</span>
                @else
                    <span class="badge bg-secondary">Pending</span>
                @endif
                Signed Contract Ready
            </p>
            @if($booking->status === 'cancelled')
                <p class="mb-0"><span class="badge bg-danger">Cancelled</span> Booking Cancelled</p>
            @elseif($booking->status === 'expired')
                <p class="mb-0"><span class="badge bg-warning text-dark">Expired</span> Booking Expired</p>
            @elseif($booking->status === 'finished')
                <p class="mb-0"><span class="badge bg-primary">Done</span> Event Completed</p>
            @elseif($booking->status === 'completed')
                <p class="mb-0"><span class="badge bg-success">Done</span> Booking Confirmed</p>
            @else
                <p class="mb-0"><span class="badge bg-secondary">Pending</span> Booking Confirmed</p>
            @endif
        </div>

        @if($booking->status === 'accepted')
            <div class="ph-card p-4">
                <h5 class="fw-semibold mb-3">Confirm Booking</h5>
                @if($booking->eventHasStarted())
                    <p class="text-muted small mb-0">This event has started, so this booking can no longer be confirmed.</p>
                @elseif($booking->isSigned())
                    <form method="POST" action="{{ route('organizer.bookings.complete', $booking) }}">
                        @csrf
                        <button class="btn ph-btn-success w-100">Confirm Booking</button>
                    </form>
                @else
                    @if($booking->signwell_document_id)
                        <p class="text-primary small mb-0">Wait for the performer to finish signing through SignWell, then check the status.</p>
                    @else
                        <p class="text-primary small mb-0">A signed contract is required before this booking can be confirmed.</p>
                    @endif
                @endif
            </div>
        @endif
    </div>
</div>
@include('partials.booking-concern-report', ['booking' => $booking, 'myConcernReports' => $myConcernReports])
@endsection
