<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\OrganizerProfile;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $this->getProfile();
        $calendarMonth = $this->getCalendarMonth($request);
        $events = $this->getEventsForMonth($calendarMonth);
        $googleBusyDates = $profile->googleCalendarBusyDates()
            ->whereBetween('date', [$calendarMonth->copy()->startOfMonth(), $calendarMonth->copy()->endOfMonth()])
            ->orderBy('date')
            ->get();

        return view('organizer.calendar.index', [
            'profile' => $profile,
            'calendarEvents' => $this->getCalendarEvents($events, $calendarMonth),
            'googleBusy' => $this->getGoogleBusyDates($googleBusyDates),
            'openEvents' => $this->getOpenEvents(),
            'calendarMonth' => $calendarMonth,
        ]);
    }

    private function getProfile(): OrganizerProfile
    {
        return Auth::user()->organizerProfile()->firstOrFail();
    }

    private function getCalendarMonth(Request $request): Carbon
    {
        $month = $request->input('month');

        if ($month) {
            try {
                return Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            } catch (\Exception $exception) {
                return now()->startOfMonth();
            }
        }

        return now()->startOfMonth();
    }

    private function getEventsForMonth(Carbon $calendarMonth): Collection
    {
        $startDate = $calendarMonth->copy()->startOfMonth();
        $endDate = $calendarMonth->copy()->endOfMonth();

        return Event::where('organizer_id', Auth::id())
            ->select(['id', 'title', 'event_date', 'end_date', 'start_time', 'end_time', 'venue', 'status'])
            ->whereDate('event_date', '<=', $endDate)
            ->where(function ($query) use ($startDate) {
                $query->whereDate('end_date', '>=', $startDate)
                    ->orWhereNull('end_date');
            })
            ->orderBy('event_date')
            ->get();
    }

    private function getCalendarEvents(Collection $events, Carbon $calendarMonth): array
    {
        $calendarEvents = [];
        $firstDayOfMonth = $calendarMonth->copy()->startOfMonth();
        $lastDayOfMonth = $calendarMonth->copy()->endOfMonth();

        foreach ($events as $event) {
            $startDate = Carbon::parse($event->event_date);
            $endDate = $startDate->copy();

            if ($event->end_date) {
                $endDate = Carbon::parse($event->end_date);
            }

            if ($startDate->lessThan($firstDayOfMonth)) {
                $startDate = $firstDayOfMonth->copy();
            }

            if ($endDate->greaterThan($lastDayOfMonth)) {
                $endDate = $lastDayOfMonth->copy();
            }

            while ($startDate->lessThanOrEqualTo($endDate)) {
                $date = $startDate->toDateString();

                $calendarEvents[$date][] = [
                    'title' => $event->title,
                    'start_time' => $event->start_time,
                    'end_time' => $event->end_time,
                    'venue' => $event->venue,
                    'status' => $event->status,
                    'url' => route('organizer.events.show', $event),
                ];

                $startDate->addDay();
            }
        }

        return $calendarEvents;
    }

    private function getGoogleBusyDates(Collection $busyDates): array
    {
        $googleBusy = [];

        foreach ($busyDates as $busyDate) {
            $googleBusy[$busyDate->date->format('Y-m-d')] = [
                'summary' => $busyDate->summary,
            ];
        }

        return $googleBusy;
    }

    private function getOpenEvents(): array
    {
        $events = Event::where('organizer_id', Auth::id())
            ->select(['id', 'title', 'event_date', 'start_time', 'venue', 'status'])
            ->where('status', 'Open')
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        $openEvents = [];
        foreach ($events as $event) {
            if (strtolower($event->status) === 'open' && ! $event->hasStarted()) {
                $openEvents[] = $event;
            }

            if (count($openEvents) === 4) {
                break;
            }
        }

        return $openEvents;
    }
}
