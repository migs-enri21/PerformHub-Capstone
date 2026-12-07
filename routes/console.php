<?php

use App\Models\Booking;
use App\Models\Event;
use App\Models\FeatureRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:list', function () {
    $users = User::query()
        ->orderBy('id')
        ->get(['id', 'first_name', 'last_name', 'email', 'username', 'role']);

    $this->table(
        ['ID', 'Name', 'Email', 'Username', 'Role'],
        $users->map(function (User $user) {
            return [
                $user->id,
                $user->fullName(),
                $user->email,
                $user->username,
                $user->role,
            ];
        })->all()
    );
})->purpose('List all users');

Artisan::command('events:refresh-statuses', function () {
    $updated = Event::refreshStatuses();

    $this->info($updated.' event status(es) refreshed.');
})->purpose('Refresh open and ended event statuses');

Artisan::command('bookings:expire-past', function () {
    $expired = Booking::expirePastUnconfirmed();
    $finished = Booking::finishPastBooked();

    $this->info($expired.' unconfirmed booking(s) expired.');
    $this->info($finished.' booked event(s) marked completed.');
})->purpose('Expire unconfirmed bookings and mark finished booked events');

Artisan::command('registration-drafts:prune', function () {
    $disk = Storage::disk('local');
    $cutoff = now()->subDays(7)->getTimestamp();
    $deleted = 0;

    foreach ($disk->directories('registration-drafts') as $directory) {
        if ($disk->lastModified($directory) < $cutoff) {
            $disk->deleteDirectory($directory);
            $deleted++;
        }
    }

    $this->info($deleted.' expired registration draft(s) removed.');
})->purpose('Remove temporary files from abandoned registrations');

Artisan::command('feature-requests:auto-decline', function () {
    $cutoff = now()->subDays(FeatureRequest::AUTO_DECLINE_AFTER_DAYS);
    $declined = 0;

    FeatureRequest::query()
        ->with('requester')
        ->where('status', FeatureRequest::STATUS_PENDING)
        ->where('created_at', '<=', $cutoff)
        ->chunkById(100, function ($requests) use ($cutoff, &$declined): void {
            foreach ($requests as $featureRequest) {
                $wasDeclined = DB::transaction(function () use ($cutoff, $featureRequest): bool {
                    $updated = FeatureRequest::query()
                        ->whereKey($featureRequest->id)
                        ->where('status', FeatureRequest::STATUS_PENDING)
                        ->where('created_at', '<=', $cutoff)
                        ->update([
                            'status' => FeatureRequest::STATUS_REJECTED,
                            'rejection_reason' => 'Automatically declined after '.FeatureRequest::AUTO_DECLINE_AFTER_DAYS.' days without admin review.',
                            'reviewed_by' => null,
                            'reviewed_at' => now(),
                            'updated_at' => now(),
                        ]);

                    if ($updated === 0) {
                        return false;
                    }

                    $requester = $featureRequest->requester;

                    if ($requester) {
                        $notificationUrl = in_array($featureRequest->type, [
                            FeatureRequest::TYPE_GENRE,
                            FeatureRequest::TYPE_SPECIALTY,
                        ], true)
                            ? route('performer.profile.edit')
                            : route('organizer.events.create');

                        Notification::send(
                            $requester,
                            'feature.rejected',
                            "{$featureRequest->typeLabel()} Request Declined",
                            "Your requested {$featureRequest->typeLabel()} '{$featureRequest->name}' was automatically declined because it was not reviewed within ".FeatureRequest::AUTO_DECLINE_AFTER_DAYS.' days.',
                            $notificationUrl
                        );
                    }

                    return true;
                });

                $declined += (int) $wasDeclined;
            }
        });

    $this->info($declined.' feature request(s) automatically declined.');
})->purpose('Decline feature requests that have been pending for four days');

Schedule::command('events:refresh-statuses')->everyMinute();
Schedule::command('bookings:expire-past')->everyMinute();
Schedule::command('registration-drafts:prune')->daily();
Schedule::command('feature-requests:auto-decline')->everyMinute()->withoutOverlapping();
