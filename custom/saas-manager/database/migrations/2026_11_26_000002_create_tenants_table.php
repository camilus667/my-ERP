<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('central')->hasTable('tenants')) {
            Schema::connection('central')->create('tenants', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('domain')->nullable()->unique();
                $table->string('db_name')->unique();
                $table->string('template')->default('blank');
                $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
                $table->string('status')->default('active');
                $table->string('admin_email');
                $table->timestamp('trial_ends_at')->nullable();
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('tenants');
    }
};
