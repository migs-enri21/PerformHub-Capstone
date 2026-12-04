@props([
    'items',
    'performer',
    'editable' => false,
    'isOwn' => false,
])

@php
    $first = $items->first();
    $postedAt = $first->created_at;
    $postedDate = $postedAt->format('F j, Y');

    if ($postedAt->greaterThanOrEqualTo(now()->subWeeks(2))) {
        $postedDate = $postedAt->diffForHumans();
    }
    $photoUrl = $performer->profilePhotoUrl();

    if ($isOwn) {
        $profileUrl = route('performer.profile.show');
    } elseif (auth()->user()->isOrganizer()) {
        $profileUrl = route('organizer.performers.show', $performer);
    } else {
        $profileUrl = route('talent.show', $performer);
    }

    $categoryNames = $performer->categoryNames();

    if (! $categoryNames) {
        $categoryNames = 'Performer';
    }
@endphp

<article class="portfolio-feed-post">
    <div class="portfolio-feed-post-header px-3 py-3 d-flex align-items-center gap-3 flex-wrap">
        <a href="{{ $profileUrl }}" class="flex-shrink-0">
            @if($photoUrl)
                <img src="{{ $photoUrl }}" alt="" class="rounded-circle portfolio-feed-avatar" width="44" height="44" loading="lazy" decoding="async">
            @else
                <span class="portfolio-feed-avatar organizer-avatar-fallback" aria-label="{{ $performer->stage_name }}">
                    {{ strtoupper(substr($performer->stage_name, 0, 1)) }}
                </span>
            @endif
        </a>
        <div class="flex-grow-1 min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ $profileUrl }}" class="text-white text-decoration-none fw-semibold mb-0">
                    {{ $performer->stage_name }}
                </a>
                @if($isOwn)
                    <span class="badge rounded-pill portfolio-your-post-badge">Your post</span>
                @endif
            </div>
            <small class="text-muted d-block">
                {{ $categoryNames }}
            </small>
            <small class="text-muted">{{ $postedDate }}</small>
        </div>

        @unless($editable || $isOwn)
            @if(auth()->user()->isOrganizer())
                <div class="ms-auto flex-shrink-0">
                    @if(auth()->user()->hasLimitedAccess())
                        <a href="{{ auth()->user()->onboardingRoute() }}" class="btn btn-sm ph-btn-primary">
                            <i class="fas fa-lock me-1"></i> Pending Verification
                        </a>
                    @else
                        <a href="{{ route('organizer.bookings.create', $performer) }}" class="btn btn-sm ph-btn-primary">
                            Send Booking Request
                        </a>
                    @endif
                </div>
            @endif
        @endunless
    </div>

    @include('partials.portfolio-collage', ['items' => $items, 'editable' => $editable])
</article>
