<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->index(
                ['organizer_id', 'status', 'event_date', 'start_time'],
                'events_organizer_status_schedule_index'
            );
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->index(
                ['organizer_id', 'status', 'end_date'],
                'bookings_organizer_status_end_date_index'
            );
            $table->index(
                ['event_id', 'status'],
                'bookings_event_status_index'
            );
            $table->index(
                ['performer_id', 'status', 'assigned_start_date', 'assigned_end_date'],
                'bookings_performer_assignment_index'
            );
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(
                ['user_id', 'is_read', 'created_at'],
                'notifications_user_read_created_index'
            );
        });

        Schema::table('portfolios', function (Blueprint $table) {
            $table->index(
                ['performer_profile_id', 'created_at'],
                'portfolios_performer_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_organizer_status_schedule_index');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_organizer_status_end_date_index');
            $table->dropIndex('bookings_event_status_index');
            $table->dropIndex('bookings_performer_assignment_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_user_read_created_index');
        });

        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropIndex('portfolios_performer_created_index');
        });
    }
};
