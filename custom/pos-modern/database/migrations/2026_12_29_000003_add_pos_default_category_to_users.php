<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'pos_default_category_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unsignedBigInteger('pos_default_category_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'pos_default_category_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('pos_default_category_id');
            });
        }
    }
};
