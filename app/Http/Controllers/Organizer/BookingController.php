<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\Notification;
use App\Models\PerformerProfile;
use App\Services\SupabaseStorageService;
use App\Services\SignWellService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(Request $request, PerformerProfile $performer): View
    {
        $this->ensurePerformerCanBeBooked($performer);
        $performer->load('categories:id,name');

        $events = $this->activeEvents();
        $selectedEvent = $this->getSelectedEvent($request);
        $existingBooking = $this->findActiveBooking($performer, $selectedEvent);
        $fromApplication = $request->boolean('from_application');

        return view('organizer.bookings.create', compact('performer','events','selectedEvent','existingBooking','fromApplication'));
    }

    public function store(Request $request, PerformerProfile $performer): RedirectResponse
    {
        $this->ensurePerformerCanBeBooked($performer);

        $event = $this->activeEvents()->firstWhere('id', $request->input('event_id'));

        if (! $event) {
            return back()->with('error', 'Select an active event before sending a booking request.');
        }

        $fromApplication = $request->boolean('from_application');

        if ($fromApplication) {
            $hasPendingApplication = EventApplication::where('event_id', $event->id)
                ->where('performer_id', $performer->user_id)
                ->where('status', 'pending')
                ->exists();

            if (! $hasPendingApplication) {
                return back()->with('error', 'This performer does not have a pending application for the selected event.');
            }
        }

        $validated = $this->validateBooking($request, $event);
        $this->ensureCategoryCanBeBooked($event, $performer, (int) $validated['category_id']);
        $this->ensureAssignmentDatesAreInsideEvent($validated, $event);
        $validated = $this->bookingDetailsFromEvent($event, $validated);

        if ($event->compensation_type === 'contest') {
            $validated['budget'] = null;
        }

        $existingBooking = $this->findActiveBooking($performer, $event);

        if ($existingBooking) {
            return back()->with('error', $this->existingBookingMessage($existingBooking));
        }

        $sameDayBooking = Booking::where('performer_id', $performer->user_id)
            ->overlappingAssignmentDates($validated['assigned_start_date'], $validated['assigned_end_date'])
            ->lockingDate()
            ->first();

        if ($sameDayBooking) {
            return back()->with('error',
                'This performer already has "'.$sameDayBooking->event_name.'" during the selected assignment dates. PerformHub allows 1 event per day.'
            );
        }

        if (! $this->performerIsAvailableForDates($performer, $validated['assigned_start_date'], $validated['assigned_end_date'])) {
            return back()->with('error', 'This performer is unavailable on one or more assigned dates.');
        }

        $validated['organizer_id'] = Auth::id();
        $validated['performer_id'] = $performer->user_id;
        $validated['source'] = 'invite';
        $validated['status'] = 'pending';

        if ($fromApplication) {
            $validated['source'] = 'application';
            $validated['status'] = 'accepted';
        }

        $booking = Booking::create($validated);

        $this->updateApplicationStatus($booking, $fromApplication);
        $this->sendBookingNotification($booking, $performer, $fromApplication);

        $successMessage = 'Booking request sent.';

        if ($fromApplication) {
            $successMessage = 'Application accepted. Upload the contract for the performer.';
        }

        return redirect()
            ->route('organizer.bookings.show', $booking)
            ->with('success', $successMessage);
    }

    public function show(Booking $booking): View
    {
        $this->ensureBookingOwner($booking);
        $booking->load('performer.performerProfile');
        $myConcernReports = $booking->concernReports()
            ->where('reporter_id', Auth::id())
            ->with('messages.sender')
            ->latest()
            ->get();

        return view('organizer.bookings.show', compact('booking', 'myConcernReports'));
    }

    public function uploadContract(Request $request, Booking $booking, SignWellService $signWell): RedirectResponse
    {
        $this->ensureBookingOwner($booking);

        if (! in_array($booking->status, ['pending', 'accepted'], true)) {
            return back()->with('warning', 'Only an active booking can receive a contract.');
        }

        if ($booking->eventHasStarted()) {
            return back()->with('warning', 'This event has already started, so a contract can no longer be uploaded.');
        }

        if (! $signWell->isConfigured()) {
            return back()->with('warning', 'SignWell must be configured before uploading a contract for e-signature.');
        }

        if ($booking->signwell_document_id) {
            return back()->with('warning', 'This contract has already been sent through SignWell and cannot be replaced.');
        }

        $file = $request->validate([
            'contract' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ])['contract'];

        $this->saveContract($booking, $file);

        if ($booking->status === 'accepted') {
            if ($signWell->isConfigured()) {
                try {
                    $signWell->sendContractForSignature($booking);
                    $this->sendContractNotification($booking, true);

                    return back()->with('success', 'Contract uploaded. The performer was notified to sign it inside PerformHub.');
                } catch (\RuntimeException $exception) {
                    return back()->with('warning', 'Contract uploaded, but SignWell could not prepare it: '.$exception->getMessage());
                }
            }

        }

        return back()->with('success', 'Contract uploaded. It will be prepared for e-signature when the performer accepts the booking.');
    }

    public function sendForSignature(Booking $booking, SignWellService $signWell): RedirectResponse
    {
        $this->ensureBookingOwner($booking);
        abort_unless($booking->status === 'accepted' && $booking->hasContract(), 400);

        if ($booking->eventHasStarted()) {
            return back()->with('warning', 'This event has already started, so a contract can no longer be sent for signature.');
        }

        if ($booking->signwell_document_id) {
            return back()->with('warning', 'This contract was already sent through SignWell.');
        }

        try {
            $signWell->sendContractForSignature($booking);
            $this->sendContractNotification($booking, true);
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Contract is ready for the performer to sign inside PerformHub.');
    }

    public function syncSignatureStatus(Booking $booking, SignWellService $signWell): RedirectResponse
    {
        $this->ensureBookingOwner($booking);

        try {
            $isNewlySigned = $signWell->syncStatus($booking);
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $booking->refresh();

        if ($isNewlySigned) {
            return back()->with('success', 'The signed contract was received from SignWell. Review it, then confirm the booking.');
        }

        if ($booking->isSigned()) {
            return back()->with('info', 'The signed contract is ready. Confirm the booking when you are ready.');
        }

        return back()->with('warning', 'The performer has not finished signing yet.');
    }

    public function complete(Booking $booking, SignWellService $signWell): RedirectResponse
    {
        $this->ensureBookingOwner($booking);

        if ($booking->status !== 'accepted') {
            return back()->with('warning', 'This booking is no longer active and cannot be confirmed.');
        }

        if ($booking->eventHasStarted()) {
            return back()->with('warning', 'This event has already started, so the booking can no longer be confirmed.');
        }

        if ($booking->signwell_document_id && ! $booking->isSigned()) {
            try {
                $signWell->syncStatus($booking);
                $booking->refresh();

            } catch (\RuntimeException $exception) {
                return back()->with('error', $exception->getMessage());
        
            }
        }

        if (! $booking->isSigned()) {
            return back()->with('warning', 'Wait for the signed contract before confirming this booking.');
        }

        if (! $this->bookingFitsEventBudget($booking)) {
            return back()->with('warning', 'This booking amount is higher than the event\'s remaining budget.');
        }

        if (! $booking->markCompletedFromSignature()) {
            return back()->with('warning', 'This performer already has a confirmed booking on that date.');
        }

        return back()->with('success', 'Booking marked as completed.');
    }

    public function approveCancel(Booking $booking): RedirectResponse
    {
        $this->ensureBookingOwner($booking);

        if (! $booking->hasCancelRequest()) {
            return back()->with('warning', 'There is no cancellation request to approve.');
        }

        $booking->update([
            'status' => 'cancelled',
            'cancel_requested_at' => null,
        ]);

        if ($booking->event_id) {
            EventApplication::where('event_id', $booking->event_id)
                ->where('performer_id', $booking->performer_id)
                ->whereIn('status', ['pending', 'invited', 'accepted'])
                ->delete();
        }

        Notification::send($booking->performer, 'booking', 'Cancellation Approved',
            'Your cancellation request for '.$booking->event_name.' was approved.',
            route('performer.bookings.show', $booking)
        );

        return back()->with('success', 'Cancellation request approved. The booking is now cancelled.');
    }

    public function declineCancel(Booking $booking): RedirectResponse
    {
        $this->ensureBookingOwner($booking);

        if (! $booking->hasCancelRequest()) {
            return back()->with('warning', 'There is no cancellation request to decline.');
        }

        $booking->update([
            'cancel_reason' => null,
            'cancel_requested_at' => null,
        ]);

        Notification::send($booking->performer, 'booking', 'Cancellation Declined',
            'Your cancellation request for '.$booking->event_name.' was declined. The booking remains active.',
            route('performer.bookings.show', $booking)
        );

        return back()->with('success', 'Cancellation request declined. The booking remains active.');
    }

    private function getSelectedEvent(Request $request): ?Event
    {
        $eventId = $request->input('event');

        if (! $eventId) {
            $eventId = $request->old('event_id');
        }

        if (! $eventId) {
            return null;
        }

        return $this->activeEvents()->firstWhere('id', $eventId);
    }

    private function activeEvents()
    {
        $events = Event::with([
                'eventType',
                'photos',
                'categories:id,name',
                'bookings:id,event_id,category_id,status',
            ])
            ->where('organizer_id', Auth::id())
            ->whereIn('status', ['Open', 'open'])
            ->whereDate('end_date', '>=', today())
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get();

        $activeEvents = collect();

        foreach ($events as $event) {
            if (! $event->hasStarted()) {
                $activeEvents->push($event);
            }
        }

        return $activeEvents;
    }

    private function validateBooking(Request $request, Event $event): array
    {
        $rules = [
            'notes' => ['nullable', 'string', 'max:1000'],
            'budget' => ['required', 'numeric', 'min:0'],
            'category_id' => ['required', 'integer'],
            'assigned_start_date' => ['required', 'date'],
            'assigned_end_date' => ['required', 'date', 'after_or_equal:assigned_start_date'],
            'event_id' => [
                'required',
                Rule::exists('events', 'id')->where(function ($query) {
                    return $query->where('organizer_id', Auth::id());
                }),
            ],
        ];

        if ($event->compensation_type === 'contest') {
            $rules['budget'] = ['nullable', 'numeric', 'min:0'];
        }

        return $request->validate($rules);
    }

    private function ensureCategoryCanBeBooked(Event $event, PerformerProfile $performer, int $categoryId): void
    {
        $eventCategory = $event->categories->firstWhere('id', $categoryId);

        if (! $eventCategory) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'category_id' => 'Choose a performer category required by the selected event.',
            ]);
        }

        $performerHasCategory = $performer->categories->contains('id', $categoryId);

        if (! $performerHasCategory) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'category_id' => 'This performer does not belong to the selected category.',
            ]);
        }

        $reservedSlots = Booking::where('event_id', $event->id)
            ->where('category_id', $categoryId)
            ->whereIn('status', ['pending', 'accepted', 'completed', 'finished'])
            ->count();

        if ($reservedSlots >= $eventCategory->pivot->performers_needed) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'category_id' => 'All available slots for this performer category are already filled.',
            ]);
        }
    }

    private function ensureAssignmentDatesAreInsideEvent(array $bookingDetails, Event $event): void
    {
        $assignedStart = Carbon::parse($bookingDetails['assigned_start_date']);
        $assignedEnd = Carbon::parse($bookingDetails['assigned_end_date']);

        if ($assignedStart->lessThan($event->event_date) || $assignedEnd->greaterThan($event->end_date)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'assigned_start_date' => 'Assignment dates must be within the selected event dates.',
            ]);
        }
    }

    private function bookingDetailsFromEvent(Event $event, array $bookingDetails): array
    {
        $bookingDetails['event_name'] = $event->title;
        $bookingDetails['event_date'] = $event->event_date;
        $bookingDetails['end_date'] = $event->end_date;
        $bookingDetails['event_time'] = Carbon::parse($event->start_time)->format('H:i');
        $bookingDetails['end_time'] = Carbon::parse($event->end_time)->format('H:i');
        $bookingDetails['venue'] = $event->venue;
        $bookingDetails['requirements'] = $event->description;

        return $bookingDetails;
    }

    private function findActiveBooking(PerformerProfile $performer, ?Event $event): ?Booking
    {
        if (!$event) {
            return null;
        }

        return Booking::where('organizer_id', Auth::id())
            ->where('performer_id', $performer->user_id)
            ->where('event_id', $event->id)
            ->whereIn('status', ['pending', 'accepted', 'completed', 'finished'])
            ->first();
    }

    private function performerIsAvailableForDates(PerformerProfile $performer, string $startDate, string $endDate): bool
    {
        $hasUnavailableDate = $performer->availabilitySchedules()
            ->whereBetween('date', [$startDate, $endDate])
            ->where('is_available', false)
            ->exists();

        if ($hasUnavailableDate) {
            return false;
        }

        $hasGoogleBusyDate = $performer->googleCalendarBusyDates()
            ->whereBetween('date', [$startDate, $endDate])
            ->exists();

        if ($hasGoogleBusyDate) {
            return false;
        }

        return true;
    }

    private function bookingFitsEventBudget(Booking $booking): bool
    {
        $event = $booking->event;

        if (! $event || ! in_array($event->compensation_type, ['fixed', 'hourly'], true)) {
            return true;
        }

        if ($event->budget === null) {
            return true;
        }

        $allocatedBudget = Booking::where('event_id', $event->id)
            ->whereIn('status', ['completed', 'finished'])
            ->where('id', '!=', $booking->id)
            ->sum('budget');

        return $allocatedBudget + (float) $booking->budget <= (float) $event->budget;
    }

    private function existingBookingMessage(Booking $booking): string
    {
        if ($booking->status === 'pending') {
            return 'A booking request has already been sent to this performer for this event.';
        }

        return 'This performer is already booked for this event.';
    }

    private function updateApplicationStatus(Booking $booking, bool $appliedFirst): void
    {
        $applicationStatus = 'invited';

        if ($appliedFirst) {
            $applicationStatus = 'accepted';
        }

        EventApplication::where('event_id', $booking->event_id)
            ->where('performer_id', $booking->performer_id)
            ->update(['status' => $applicationStatus]);
    }

    private function sendBookingNotification(Booking $booking, PerformerProfile $performer, bool $appliedFirst): void
    {
        if ($appliedFirst) {
            Notification::send($performer->user, 'booking', 'Application Accepted',
                Auth::user()->name.' accepted your application for '.$booking->event_name.'. Wait for the organizer to prepare the e-signature contract.',
                route('performer.bookings.show', $booking)
            );

            return;
        }

        Notification::send($performer->user, 'booking', 'New Booking Request',
            Auth::user()->name.' sent you a booking request for '.$booking->event_name,
            route('performer.bookings.show', $booking)
        );
    }

    private function ensureBookingOwner(Booking $booking): void
    {
        abort_unless($booking->organizer_id === Auth::id(), 403);
    }

    private function ensurePerformerCanBeBooked(PerformerProfile $performer): void
    {
        $performer->loadMissing('user');

        if (
            !$performer->user
            || !$performer->user->is_active
            || !$performer->user->is_verified
            || !$performer->user->hasCompletedOnboarding()
            || !$performer->is_verified_badge
        ) {
            abort(404);
        }
    }

    private function saveContract(Booking $booking, $file): void
    {
        $storage = new SupabaseStorageService();

        if ($booking->contract_path) {
            $storage->delete('organizer-files', $booking->contract_path);
        }

        if ($booking->signed_contract_path) {
            $storage->delete('organizer-files', $booking->signed_contract_path);
        }

        $path = $storage->upload($file, 'organizer-files', 'contract', Auth::id());

        $booking->update([
            'contract_path' => $path,
            'signed_contract_path' => null,
            'signed_contract_uploaded_at' => null,
            'signwell_document_id' => null,
            'signwell_status' => null,
            'signwell_signing_url' => null,
            'signwell_sent_at' => null,
            'signwell_completed_at' => null,
            'performer_confirmed_contract' => false,
            'contract_confirmed_at' => null,
        ]);
    }

    private function sendContractNotification(Booking $booking, bool $isElectronic): void
    {
        $message = 'A contract has been uploaded for '.$booking->event_name;

        if ($isElectronic) {
            $message = 'A contract is ready for you to sign inside PerformHub for '.$booking->event_name.'.';
        }

        Notification::send($booking->performer, 'contract', 'Contract Uploaded', $message,
            route('performer.bookings.show', $booking)
        );
    }
}
