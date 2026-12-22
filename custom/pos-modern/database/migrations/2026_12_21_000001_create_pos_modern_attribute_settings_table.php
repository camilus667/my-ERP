<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_modern_attribute_settings')) {
            return;
        }

        Schema::create('pos_modern_attribute_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('attribute_id')->unique();
            $table->boolean('manual_order')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_modern_attribute_settings');
    }
};
