<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pos_modern_discounts')) {
            return;
        }

        Schema::table('pos_modern_discounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('pos_modern_discounts', 'schedule_days')) {
                $table->json('schedule_days')->nullable()->after('ends_at');
            }
            if (! Schema::hasColumn('pos_modern_discounts', 'schedule_start_time')) {
                $table->string('schedule_start_time', 5)->nullable()->after('schedule_days');
            }
            if (! Schema::hasColumn('pos_modern_discounts', 'schedule_end_time')) {
                $table->string('schedule_end_time', 5)->nullable()->after('schedule_start_time');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pos_modern_discounts')) {
            return;
        }

        Schema::table('pos_modern_discounts', function (Blueprint $table): void {
            foreach (['schedule_end_time', 'schedule_start_time', 'schedule_days'] as $col) {
                if (Schema::hasColumn('pos_modern_discounts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
