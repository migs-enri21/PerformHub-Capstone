<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->string('action', 20)->nullable();
            $table->index('action');
        });

        foreach ([
            'created' => ['created ', 'submitted ', 'booked ', 'joined ', 'added ', 'requested '],
            'deleted' => ['deleted ', 'removed ', 'withdrew '],
            'updated' => ['updated ', 'verified ', 'removed verification ', 'reactivated ', 'suspended ', 'changed ', 'reviewed '],
        ] as $action => $prefixes) {
            foreach ($prefixes as $prefix) {
                DB::table('activity_logs')
                    ->whereRaw('LOWER(description) LIKE ?', [$prefix.'%'])
                    ->update(['action' => $action]);
            }
        }

        Schema::table('concern_reports', function (Blueprint $table): void {
            $table->string('priority', 20)->default('normal');
            $table->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['priority', 'status']);
        });

        Schema::create('concern_report_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('concern_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            $table->timestamps();
            $table->index(['concern_report_id', 'created_at']);
        });

        DB::table('concern_reports')
            ->whereNotNull('admin_response')
            ->where('admin_response', '<>', '')
            ->orderBy('id')
            ->chunkById(500, function ($reports): void {
                foreach ($reports as $report) {
                    DB::table('concern_report_messages')->insert([
                        'concern_report_id' => $report->id,
                        'sender_id' => $report->reviewed_by,
                        'message' => $report->admin_response,
                        'created_at' => $report->reviewed_at ?? $report->updated_at,
                        'updated_at' => $report->reviewed_at ?? $report->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('concern_report_messages');

        Schema::table('concern_reports', function (Blueprint $table): void {
            $table->dropIndex(['priority', 'status']);
            $table->dropForeign(['assigned_admin_id']);
            $table->dropColumn(['priority', 'assigned_admin_id']);
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex(['action']);
            $table->dropColumn('action');
        });
    }
};
