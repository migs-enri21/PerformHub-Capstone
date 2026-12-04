<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('event_category', 'performers_needed')) {
            Schema::table('event_category', function (Blueprint $table) {
                $table->unsignedInteger('performers_needed')->default(1)->after('category_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('event_category', 'performers_needed')) {
            Schema::table('event_category', function (Blueprint $table) {
                $table->dropColumn('performers_needed');
            });
        }
    }
};
