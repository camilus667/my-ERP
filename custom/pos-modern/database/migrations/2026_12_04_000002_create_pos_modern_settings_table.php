<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_modern_settings')) {
            return;
        }

        Schema::create('pos_modern_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('config_id')->unique();
            $table->string('default_document_mode', 20)->default('receipt'); // receipt | invoice | quotation
            $table->boolean('allow_receipt_mode')->default(true);
            $table->boolean('allow_invoice_mode')->default(true);
            $table->boolean('allow_quotation_mode')->default(true);
            $table->boolean('allow_manual_discount')->default(true);
            $table->boolean('require_pin_for_manual_discount')->default(false);
            $table->string('supervisor_pin_hash')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_modern_settings');
    }
};
