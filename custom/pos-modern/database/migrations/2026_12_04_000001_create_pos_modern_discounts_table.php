<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_modern_discounts')) {
            return;
        }

        Schema::create('pos_modern_discounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('name');
            $table->string('code')->nullable()->index();
            $table->string('type', 20)->default('percentage'); // percentage | fixed
            $table->decimal('value', 15, 4)->default(0);
            $table->string('scope', 20)->default('cart'); // cart | line
            $table->decimal('min_amount', 15, 4)->default(0);
            $table->decimal('max_discount_amount', 15, 4)->nullable();
            $table->boolean('requires_pin')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_modern_discounts');
    }
};
