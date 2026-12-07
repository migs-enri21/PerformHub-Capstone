<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Category;
use App\Models\ConcernReport;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventType;
use App\Models\FeatureRequest;
use App\Models\Genre;
use App\Models\OrganizerProfile;
use App\Models\PerformerProfile;
use App\Models\Portfolio;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created');
    }

    public function updated(Model $model): void
    {
        if (! $this->hasTrackableChanges($model)) {
            return;
        }

        $this->record($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted');
    }

    private function record(Model $model, string $action): void
    {
        $actor = Auth::user();

        if (! $actor && $model instanceof User && $action === 'created' && ! app()->runningInConsole()) {
            $actor = $model;
        }

        if (! $actor) {
            return;
        }

        $description = $this->description($model, $action, $actor);

        if (! $description) {
            return;
        }

        $request = request();
        $requestKey = 'activity-log:'.$model->getMorphClass().':'.$model->getKey();

        if ($request->attributes->has($requestKey)) {
            return;
        }

        $request->attributes->set($requestKey, true);

        ActivityLog::query()->create([
            'actor_id' => $actor->getKey(),
            'actor_name' => $actor->fullName() ?: ($actor->username ?: 'User'),
            'description' => $description,
            'action' => $action,
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->getKey(),
        ]);
    }

    private function hasTrackableChanges(Model $model): bool
    {
        $changes = array_keys($model->getChanges());
        $trackableFields = $this->trackableFields($model);

        if (! array_intersect($changes, $trackableFields)) {
            return false;
        }

        if ($model instanceof Event
            && in_array('status', $changes, true)
            && strtolower((string) $model->status) === 'ended'
            && count(array_diff($changes, ['status', 'updated_at'])) === 0) {
            return false;
        }

        if ($model instanceof Booking
            && in_array('status', $changes, true)
            && in_array($model->status, ['expired', 'finished'], true)
            && count(array_diff($changes, ['status', 'updated_at'])) === 0) {
            return false;
        }

        return true;
    }

    private function trackableFields(Model $model): array
    {
        if ($model instanceof User) {
            return ['is_verified', 'is_active', 'role', 'profile_checked_by_admin'];
        }

        if ($model instanceof Event) {
            return ['title', 'description', 'event_type_id', 'event_date', 'end_date', 'venue', 'cover_photo', 'status'];
        }

        if ($model instanceof Booking) {
            return [
                'status',
                'event_name',
                'event_date',
                'end_date',
                'assigned_start_date',
                'assigned_end_date',
                'performer_id',
                'organizer_id',
                'event_id',
                'budget',
                'contract_path',
                'signed_contract_path',
            ];
        }

        if ($model instanceof PerformerProfile) {
            return [
                'stage_name',
                'bio',
                'genre',
                'specialty',
                'rate_per_hour',
                'rate_per_day',
                'location',
                'region',
                'city',
                'barangay',
                'profile_photo',
                'banner_photo',
                'social_facebook',
                'social_facebook_followers',
                'social_instagram',
                'social_instagram_followers',
                'social_youtube',
                'social_youtube_subscribers',
                'social_tiktok',
                'social_tiktok_followers',
                'social_twitter',
                'social_twitter_followers',
            ];
        }

        if ($model instanceof OrganizerProfile) {
            return [
                'organization_name',
                'organization_type',
                'bio',
                'location',
                'region',
                'city',
                'barangay',
                'profile_photo',
                'banner_photo',
                'phone',
                'website',
            ];
        }

        if ($model instanceof Portfolio) {
            return ['type', 'file_path', 'event_name', 'caption', 'category_ids'];
        }

        if ($model instanceof EventApplication || $model instanceof FeatureRequest) {
            return ['status'];
        }

        if ($model instanceof ConcernReport) {
            return ['status', 'priority', 'assigned_admin_id', 'admin_response'];
        }

        if ($model instanceof Category || $model instanceof EventType || $model instanceof Genre || $model instanceof Specialty) {
            return ['name', 'description', 'is_active', 'category_id'];
        }

        return [];
    }

    private function description(Model $model, string $action, User $actor): ?string
    {
        if ($model instanceof User) {
            return $this->userDescription($model, $action, $actor);
        }

        if ($model instanceof Event) {
            $eventName = '"'.($model->title ?: 'Untitled event').'"';

            return match ($action) {
                'created' => "created event {$eventName}",
                'updated' => "updated event {$eventName}",
                'deleted' => "deleted event {$eventName}",
                default => null,
            };
        }

        if ($model instanceof Booking) {
            $eventName = '"'.($model->event_name ?: 'an event').'"';
            $performerName = $model->performer?->fullName();

            return match ($action) {
                'created' => $performerName
                    ? "booked {$performerName} for {$eventName}"
                    : "created a booking for {$eventName}",
                'updated' => "updated a booking for {$eventName}",
                'deleted' => "removed a booking for {$eventName}",
                default => null,
            };
        }

        if ($model instanceof PerformerProfile || $model instanceof OrganizerProfile) {
            $owner = $model->user;
            $isPerformer = $model instanceof PerformerProfile;
            $profileType = $isPerformer ? 'performer' : 'organizer';
            $isOwner = $owner && $owner->is($actor);
            $subjectName = $owner?->fullName() ?: 'a user';

            if ($isOwner) {
                return match ($action) {
                    'created' => "created their {$profileType} profile",
                    'updated' => "updated their {$profileType} profile",
                    'deleted' => "deleted their {$profileType} profile",
                    default => null,
                };
            }

            return match ($action) {
                'created' => "created a {$profileType} profile for {$subjectName}",
                'updated' => "updated the {$profileType} profile for {$subjectName}",
                'deleted' => "deleted the {$profileType} profile for {$subjectName}",
                default => null,
            };
        }

        if ($model instanceof Portfolio) {
            return match ($action) {
                'created' => 'added an item to their portfolio',
                'updated' => 'updated a portfolio item',
                'deleted' => 'removed a portfolio item',
                default => null,
            };
        }

        if ($model instanceof EventApplication) {
            $eventName = '"'.($model->event?->title ?: 'an event').'"';

            return match ($action) {
                'created' => "applied to {$eventName}",
                'updated' => "updated an application for {$eventName}",
                'deleted' => "withdrew an application for {$eventName}",
                default => null,
            };
        }

        if ($model instanceof FeatureRequest) {
            $requestName = '"'.($model->name ?: 'an option').'"';

            return match ($action) {
                'created' => 'requested a '.$model->typeLabel().' '.$requestName,
                'updated' => 'reviewed a '.$model->typeLabel().' request '.$requestName,
                'deleted' => 'removed a '.$model->typeLabel().' request '.$requestName,
                default => null,
            };
        }

        if ($model instanceof ConcernReport) {
            $reportType = $model->type === ConcernReport::TYPE_DISPUTE ? 'dispute' : 'concern';

            return match ($action) {
                'created' => "submitted a {$reportType} report",
                'updated' => "updated a {$reportType} report",
                'deleted' => "deleted a {$reportType} report",
                default => null,
            };
        }

        if ($model instanceof Category || $model instanceof EventType || $model instanceof Genre || $model instanceof Specialty) {
            $type = match (true) {
                $model instanceof EventType => 'event type',
                $model instanceof Genre => 'genre',
                $model instanceof Specialty => 'specialty',
                default => 'category',
            };
            $name = '"'.($model->name ?: 'Unnamed').'"';

            return match ($action) {
                'created' => "created {$type} {$name}",
                'updated' => "updated {$type} {$name}",
                'deleted' => "deleted {$type} {$name}",
                default => null,
            };
        }

        return null;
    }

    private function userDescription(User $user, string $action, User $actor): ?string
    {
        $userName = $user->fullName() ?: 'a user';

        if ($action === 'created') {
            return $user->is($actor) ? 'joined PerformHub' : "created an account for {$userName}";
        }

        if ($action === 'deleted') {
            return "deleted the account for {$userName}";
        }

        if ($user->wasChanged('is_verified')) {
            return $user->is_verified
                ? "verified the account for {$userName}"
                : "removed verification from {$userName}'s account";
        }

        if ($user->wasChanged('is_active')) {
            return $user->is_active
                ? "reactivated the account for {$userName}"
                : "suspended the account for {$userName}";
        }

        if ($user->wasChanged('role')) {
            return "changed the role for {$userName}";
        }

        if ($user->wasChanged('profile_checked_by_admin')) {
            return "updated the profile review status for {$userName}";
        }

        return null;
    }
}
