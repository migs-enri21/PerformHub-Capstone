<?php

namespace App\Http\Controllers\Performer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\EventApplication;
use App\Services\SignWellService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

use Illuminate\Http\Request;

class BookingController extends Controller
{

    public function index(Request $request): View
    {
        Booking::sweepPastBookings();

        $status = $request->query('status');

        $query = Booking::where('performer_id', Auth::id())
            ->with('organizer.organizerProfile');

        if ($status === 'cancel') {
            $query->cancelRequested();
            $listFilter = 'cancel';
        } elseif ($status === 'accepted') {
            // Match dashboard "Upcoming Bookings": accepted + booked (completed), still ongoing by assignment end.
            $query->whereIn('status', ['accepted', 'completed'])
                ->whereDate('assigned_end_date', '>=', today());
            $listFilter = 'accepted';
        } elseif (in_array($status, ['pending', 'completed', 'finished', 'rejected', 'cancelled', 'expired'], true)) {
            $query->where('status', $status);
            $listFilter = $status;
        } else {
            $listFilter = null;
        }

        if (in_array($listFilter, ['accepted', 'pending', 'cancel'], true)) {
            $query->orderBy('assigned_start_date')->orderBy('event_time')->orderBy('id');
        } else {
            $query->orderByDesc('assigned_start_date')->orderByDesc('event_time')->orderByDesc('id');
        }
        
        $bookings = $query->paginate(10)->withQueryString();

        return view('performer.bookings.index', compact('bookings', 'listFilter'));
    }

    public function show(Booking $booking): View
    {
        abort_unless($booking->performer_id === Auth::id(), 403);
        Booking::sweepPastBookings();
        $booking->refresh();
        $booking->load('organizer.organizerProfile');
        $myConcernReports = $booking->concernReports()
            ->where('reporter_id', Auth::id())
            ->with('messages.sender')
            ->latest()
            ->get();
        $dayConflict = $booking->status === 'pending'
            ? $booking->sameDayConfirmedConflict()
            : null;

        return view('performer.bookings.show', compact('booking', 'dayConflict', 'myConcernReports'));
    }

    public function accept(Booking $booking, SignWellService $signWell): RedirectResponse
    {
        abort_unless($booking->performer_id === Auth::id(), 403);
        abort_unless($booking->status === 'pending', 400);

        if ($booking->eventHasStarted()) {
            return back()->with('warning', 'This event has already started, so the booking can no longer be accepted.');
        }

        $conflict = $booking->sameDayConfirmedConflict();

        if ($conflict) {
            return back()->with(
                'warning',
                'You already have "'.$conflict->event_name.'" during '.$booking->assignmentDateRangeLabel().'. PerformHub allows 1 event per day.'
            );
        }

        $booking->update(['status' => 'accepted']);

        if ($booking->event_id) {
            EventApplication::where('event_id', $booking->event_id)
                ->where('performer_id', $booking->performer_id)
                ->update(['status' => 'accepted']);
        }

        Notification::send(
            $booking->organizer,
            'booking',
            'Booking Accepted',
            Auth::user()->name.' accepted your booking for '.$booking->event_name,
            route('organizer.bookings.show', $booking)
        );

        $message = 'Booking accepted.';

        if ($booking->hasContract() && ! $booking->signwell_document_id && $signWell->isConfigured()) {
            try {
                $signWell->sendContractForSignature($booking);
                $message = 'Booking accepted. Your contract is ready for electronic signature.';
            } catch (\RuntimeException $exception) {
                $message = 'Booking accepted. The organizer contract is available, but electronic signing is not ready yet.';
            }
        }

        return back()->with('success', $message);
    }

    public function reject(Booking $booking): RedirectResponse
    {
        abort_unless($booking->performer_id === Auth::id(), 403);
        abort_unless($booking->status === 'pending', 400);

        $booking->update(['status' => 'rejected']);

        if ($booking->event_id) {
            EventApplication::where('event_id', $booking->event_id)
                ->where('performer_id', $booking->performer_id)
                ->update(['status' => 'declined']);
        }

        Notification::send(
            $booking->organizer,
            'booking',
            'Booking Rejected',
            Auth::user()->name.' declined your booking for '.$booking->event_name,
            route('organizer.bookings.show', $booking)
        );

        return back()->with('success', 'Booking rejected.');
    }

    public function requestCancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->performer_id === Auth::id(), 403);

        if (! $booking->canRequestCancel()) {
            return back()->with('warning', 'This booking can no longer be cancelled.');
        }

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ]);

        $booking->update([
            'cancel_reason' => $validated['cancel_reason'],
            'cancel_requested_at' => now(),
        ]);

        Notification::send(
            $booking->organizer,
            'booking',
            'Cancel Request',
            Auth::user()->name.' asked to cancel '.$booking->event_name.'.',
            route('organizer.bookings.show', $booking)
        );

        return back()->with('success', 'Cancel request sent to the organizer.');
    }

    public function signContract(Booking $booking, SignWellService $signWell)
    {
        abort_unless($booking->performer_id === Auth::id(), 403);
        abort_unless($booking->status === 'accepted' && $booking->signwell_document_id, 400);

        if ($booking->eventHasStarted()) {
            return redirect()
                ->route('performer.bookings.show', $booking)
                ->with('warning', 'This event has already started, so it can no longer be signed.');
        }

        try {
            $signingUrl = $signWell->signingUrl($booking);
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route('performer.bookings.show', $booking)
                ->with('error', $exception->getMessage());
        }

        if (! $signingUrl) {
            return redirect()
                ->route('performer.bookings.show', $booking)
                ->with('warning', 'The signing screen is not ready yet. Please try again shortly.');
        }

        return view('performer.bookings.sign', compact('booking', 'signingUrl'));
    }

    public function syncElectronicSignature(Booking $booking, SignWellService $signWell): RedirectResponse
    {
        abort_unless($booking->performer_id === Auth::id(), 403);

        try {
            $isNewlySigned = $signWell->syncStatus($booking);
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route('performer.bookings.show', $booking)
                ->with('warning', 'Your signature was completed. The signed PDF is still being prepared, so check the booking again shortly.');
        }

        $booking->refresh();

        if ($isNewlySigned) {
            Notification::send(
                $booking->organizer,
                'contract',
                'Contract Electronically Signed',
                Auth::user()->name.' signed the contract for '.$booking->event_name.'. Review and confirm the booking.',
                route('organizer.bookings.show', $booking)
            );
        }

        if (! $booking->isSigned()) {
            return redirect()
                ->route('performer.bookings.show', $booking)
                ->with('warning', 'Your signature is still being processed. Please check the booking again shortly.');
        }

        return redirect()
            ->route('performer.bookings.show', $booking)
            ->with('success', 'Electronic signature completed. The organizer will now review and confirm the booking.');
    }
}
