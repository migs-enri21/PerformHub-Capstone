<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Portfolio;
use App\Services\PerformerRecommendationService;
use App\Support\PortfolioFeed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('organizer.dashboard', $this->getDashboardData());
    }

    public function suggestions(PerformerRecommendationService $recommendations): View
    {
        $recommendationEvent = $this->getNearestOpenEvent();
        $recommendedPerformers = collect();

        if ($recommendationEvent) {
            $recommendedPerformers = $recommendations->forEvent($recommendationEvent);
        }

        return view('organizer.dashboard.suggested-performers', compact('recommendationEvent', 'recommendedPerformers'));
    }

    public function activity(PerformerRecommendationService $recommendations): View
    {
        $recommendationEvent = $this->getNearestOpenEvent();
        $recommendedPerformers = collect();

        if ($recommendationEvent) {
            $recommendedPerformers = $recommendations->forEvent($recommendationEvent);
        }

        return view('organizer.dashboard.activity-feed', [
            'feedPosts' => $this->getFeedPosts($recommendedPerformers),
        ]);
    }

    private function getDashboardData(): array
    {
        $overviewData = $this->getOverviewData();

        return array_merge($overviewData, [
            'recentNotifications' => $this->getRecentNotifications(),
        ]);
    }

    private function getNearestOpenEvent(): ?Event
    {
        $events = Event::where('organizer_id', Auth::id())
            ->with('categories:id')
            ->where('status', 'Open')
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        foreach ($events as $event) {
            if (! $event->hasStarted()) {
                return $event;
            }
        }

        return null;
    }

    private function getOverviewData(): array
    {
        $events = Event::where('organizer_id', Auth::id())
            ->with('categories:id')
            ->where('status', 'Open')
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        $openEvents = collect();

        foreach ($events as $event) {
            if (! $event->hasStarted()) {
                $openEvents->push($event);
            }

            if ($openEvents->count() === 3) {
                break;
            }
        }

        return [
            'openEvents' => $openEvents,
            'pendingBookings' => Booking::where('organizer_id', Auth::id())
                ->where('status', 'pending')
                ->count(),
            'activeBookings' => Booking::where('organizer_id', Auth::id())
                ->where('status', 'accepted')
                ->whereDate('end_date', '>=', today())
                ->count(),
            'cancelRequests' => Booking::where('organizer_id', Auth::id())
                ->whereNotNull('cancel_requested_at')
                ->whereIn('status', ['accepted', 'completed'])
                ->count(),
        ];
    }

    private function getRecentNotifications(): Collection
    {
        return Auth::user()->notifications()->latest()->take(3)->get();
    }

    private function getFeedPosts(Collection $recommendedPerformers): Collection
    {
        $eventPosts = Event::with(['organizer.organizerProfile', 'photos'])
            ->where('organizer_id', Auth::id())
            ->latest()
            ->take(6)
            ->get()
            ->map(function (Event $event) {
                return [
                    'type' => 'event',
                    'created_at' => $event->created_at,
                    'event' => $event,
                ];
            });

        $recommendedPerformerIds = $recommendedPerformers->pluck('id');
        $portfolioPosts = collect();

        if ($recommendedPerformerIds->isNotEmpty()) {
            $portfolioPosts = PortfolioFeed::groupItems(
                Portfolio::with(['performerProfile.categories'])
                    ->whereIn('performer_profile_id', $recommendedPerformerIds)
                    ->latest()
                    ->take(24)
                    ->get()
            )
                ->take(6)
                ->map(function (Collection $items) {
                    return [
                        'type' => 'portfolio',
                        'created_at' => $items->first()->created_at,
                        'items' => $items,
                        'performer' => $items->first()->performerProfile,
                    ];
                });
        }

        return $eventPosts
            ->concat($portfolioPosts)
            ->sortByDesc('created_at')
            ->take(6)
            ->values();
    }
}
