<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasAssignmentStartDate = Schema::hasColumn('bookings', 'assigned_start_date');
        $hasAssignmentEndDate = Schema::hasColumn('bookings', 'assigned_end_date');

        if (! $hasAssignmentStartDate || ! $hasAssignmentEndDate) {
            Schema::table('bookings', function (Blueprint $table) use ($hasAssignmentStartDate, $hasAssignmentEndDate) {
                if (! $hasAssignmentStartDate) {
                    $table->date('assigned_start_date')->nullable();
                }

                if (! $hasAssignmentEndDate) {
                    $table->date('assigned_end_date')->nullable();
                }
            });
        }

        DB::table('bookings')
            ->whereNull('assigned_start_date')
            ->update(['assigned_start_date' => DB::raw('event_date')]);

        DB::table('bookings')
            ->whereNull('assigned_end_date')
            ->update(['assigned_end_date' => DB::raw('COALESCE(end_date, event_date)')]);
    }

    public function down(): void
    {
        
    }
};
