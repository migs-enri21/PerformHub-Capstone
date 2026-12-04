<turbo-frame id="organizer-suggested-performers">
    <div class="org-panel mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Suggested Performers</h5>
            <a href="{{ route('organizer.performers.index') }}" class="small">Browse all</a>
        </div>

        @if($recommendationEvent)
            <p class="text-muted small mb-3">Based on your nearest open event: {{ $recommendationEvent->title }}</p>

            @if(! empty($recommendationEvent->preferred_genres))
                <p class="text-muted small mb-3">Required categories are matched first. Preferred genres are shown first within those matches.</p>
            @endif

            <div class="organizer-suggested-performers">
                @forelse($recommendedPerformers as $performer)
                    <a href="{{ route('organizer.performers.show', $performer) }}" class="organizer-suggested-performer">
                        @if($performer->profilePhotoUrl())
                            <img src="{{ $performer->profilePhotoUrl() }}" alt="{{ $performer->stage_name }}" class="rounded-circle" width="48" height="48" loading="lazy" decoding="async">
                        @else
                            <span class="organizer-avatar-fallback organizer-avatar-fallback-sm" aria-label="{{ $performer->stage_name }}">
                                {{ strtoupper(substr($performer->stage_name, 0, 1)) }}
                            </span>
                        @endif

                        <div class="organizer-suggested-performer-info">
                            <div>
                                <strong>{{ $performer->stage_name }}</strong>
                                <span class="badge bg-success ms-1">Verified</span>
                            </div>

                            @if($performer->categoryNames())
                                <small class="text-muted d-block">{{ $performer->categoryNames() }}</small>
                            @else
                                <small class="text-muted d-block">Performer</small>
                            @endif

                            @php
                                $genreLabel = $performer->genreLabel();
                            @endphp

                            @if($genreLabel)
                                <small class="text-muted d-block">Genre: {{ $genreLabel }}</small>
                            @endif

                            @if($performer->portfolios_count)
                                <small class="text-primary">{{ $performer->portfolios_count }} portfolio {{ Str::plural('item', $performer->portfolios_count) }}</small>
                            @endif
                        </div>
                    </a>
                @empty
                    <p class="text-muted mb-0">No verified performers match this event's categories yet.</p>
                @endforelse
            </div>
        @else
            <p class="text-muted mb-0">Create an open event to receive performer suggestions.</p>
        @endif
    </div>
</turbo-frame>
