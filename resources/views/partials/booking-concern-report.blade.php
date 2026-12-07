@php
    $reportRoute = auth()->user()->isOrganizer()
        ? 'organizer.bookings.reports.store'
        : 'performer.bookings.reports.store';
    $reportReplyRoute = auth()->user()->isOrganizer()
        ? 'organizer.bookings.reports.reply'
        : 'performer.bookings.reports.reply';
    $hasOpenReport = $myConcernReports->contains(fn ($report) => in_array($report->status, [
        \App\Models\ConcernReport::STATUS_PENDING,
        \App\Models\ConcernReport::STATUS_UNDER_REVIEW,
    ], true));
@endphp

<div class="ph-card p-4 mt-4">
    <h5 class="fw-semibold mb-1">Report a Concern or Dispute</h5>
    <p class="text-muted small mb-3">Reports about this booking are shared privately with the PerformHub admin team.</p>

    @if($myConcernReports->isNotEmpty())
        <div class="mb-3">
            @foreach($myConcernReports as $report)
                @php
                    $statusClass = match ($report->status) {
                        \App\Models\ConcernReport::STATUS_PENDING => 'bg-warning text-dark',
                        \App\Models\ConcernReport::STATUS_UNDER_REVIEW => 'bg-info text-dark',
                        \App\Models\ConcernReport::STATUS_RESOLVED => 'bg-success',
                        default => 'bg-secondary',
                    };
                @endphp
                <div class="border rounded-3 p-3 mb-2">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="badge bg-light text-dark">{{ ucfirst($report->type) }}</span>
                            <strong class="ms-1">{{ $report->subject }}</strong>
                        </div>
                        <span class="badge {{ $statusClass }}">{{ ucwords(str_replace('_', ' ', $report->status)) }}</span>
                    </div>
                    <p class="small mb-2">{{ $report->details }}</p>
                    @if($report->messages->isNotEmpty())
                        <div class="border-top pt-3 mb-3">
                            <strong class="small d-block mb-2">Report conversation</strong>
                            @foreach($report->messages as $message)
                                <div class="bg-light rounded-3 p-2 mb-2">
                                    <div class="small text-muted mb-1">
                                        {{ $message->sender?->fullName() ?? 'Former user' }}
                                        · {{ $message->created_at->diffForHumans() }}
                                    </div>
                                    <div class="small" style="white-space: pre-line;">{{ $message->message }}</div>
                                </div>
                            @endforeach
                        </div>
                    @elseif($report->admin_response)
                        <div class="alert alert-light border small mb-3">
                            <strong>Admin response:</strong> {{ $report->admin_response }}
                        </div>
                    @endif

                    @if(in_array($report->status, [
                        \App\Models\ConcernReport::STATUS_PENDING,
                        \App\Models\ConcernReport::STATUS_UNDER_REVIEW,
                    ], true))
                        <form method="POST" action="{{ route($reportReplyRoute, [$booking, $report]) }}">
                            @csrf
                            <label class="form-label small" for="reportResponse{{ $report->id }}">Add a response</label>
                            <textarea class="form-control ph-input mb-2" id="reportResponse{{ $report->id }}" name="message" rows="2" maxlength="5000" required>{{ old('message') }}</textarea>
                            @error('message')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                            <button class="btn btn-sm btn-outline-primary" type="submit">Send Response</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if($hasOpenReport)
        <p class="text-muted small mb-0">You already have an open report for this booking. You can submit another after it is resolved or dismissed.</p>
    @else
        <form method="POST" action="{{ route($reportRoute, $booking) }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="concernReportType">Report type</label>
                    <select class="form-select ph-input" id="concernReportType" name="type" required>
                        <option value="concern" @selected(old('type') === 'concern')>Concern</option>
                        <option value="dispute" @selected(old('type') === 'dispute')>Dispute</option>
                    </select>
                    @error('type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="concernReportSubject">Summary</label>
                    <input class="form-control ph-input" id="concernReportSubject" name="subject" maxlength="160" value="{{ old('subject') }}" required>
                    @error('subject')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="concernReportDetails">Details</label>
                    <textarea class="form-control ph-input" id="concernReportDetails" name="details" rows="4" maxlength="5000" required>{{ old('details') }}</textarea>
                    @error('details')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <button class="btn ph-btn-primary" type="submit">Send Report to Admin</button>
                </div>
            </div>
        </form>
    @endif
</div>
