<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_modern_approval_requests')) {
            return;
        }

        Schema::create('pos_modern_approval_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->unsignedBigInteger('requested_by')->nullable()->index();
            $table->string('type', 32)->default('refund'); // refund | cancel
            $table->text('reason')->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 32)->default('pending')->index(); // pending | approved | rejected
            $table->unsignedBigInteger('reviewed_by')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_modern_approval_requests');
    }
};
