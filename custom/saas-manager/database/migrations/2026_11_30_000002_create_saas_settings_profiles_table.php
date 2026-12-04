<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('central')->hasTable('saas_settings_profiles')) {
            Schema::connection('central')->create('saas_settings_profiles', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->unique();
                $table->string('preset_key', 50)->nullable();
                $table->json('disabled_slugs');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('saas_settings_profiles');
    }
};
