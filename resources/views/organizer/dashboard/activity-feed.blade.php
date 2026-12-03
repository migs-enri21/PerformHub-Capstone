<turbo-frame id="organizer-activity-feed">
    <section class="mb-4">
        <h5 class="fw-bold mb-1">Recent Activity</h5>
        <p class="text-muted small mb-3">Your event posts and recent portfolio posts from suggested performers.</p>

        <div class="portfolio-feed-stream">
            @forelse($feedPosts as $post)
                @if($post['type'] === 'event')
                    @include('partials.event-activity-post', ['event' => $post['event']])
                @else
                    @include('partials.portfolio-feed-post', [
                        'items' => $post['items'],
                        'performer' => $post['performer']
                    ])
                @endif
            @empty
                <div class="org-panel text-center text-muted">No activity yet.</div>
            @endforelse
        </div>
    </section>
</turbo-frame>
