<div class="list-group list-group-flush">
    @forelse($activities as $activity)
        <div class="list-group-item border-0 border-bottom px-0 py-3">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div class="d-flex align-items-start gap-3">
                    <span class="admin-activity-icon rounded-circle d-inline-flex align-items-center justify-content-center">
                        <i class="fas fa-bolt" aria-hidden="true"></i>
                    </span>
                    <div>
                        @if($activity->actor)
                            <a class="fw-semibold text-decoration-none" href="{{ route('admin.users.show', $activity->actor) }}">{{ $activity->actor_name }}</a>
                        @else
                            <span class="fw-semibold">{{ $activity->actor_name }}</span>
                        @endif
                        <span class="text-muted">{{ $activity->description }}</span>
                    </div>
                </div>
                <time class="small text-muted text-nowrap" datetime="{{ $activity->created_at->toIso8601String() }}">
                    {{ $activity->created_at->diffForHumans() }}
                </time>
            </div>
        </div>
    @empty
        <div class="rounded-3 border p-4 text-center text-muted">
            {{ $emptyMessage ?? 'No activity has been recorded yet.' }}
        </div>
    @endforelse
</div>
