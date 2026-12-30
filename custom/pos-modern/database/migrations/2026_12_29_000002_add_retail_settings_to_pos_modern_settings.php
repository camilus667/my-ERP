<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pos_modern_settings')) {
            return;
        }

        Schema::table('pos_modern_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('pos_modern_settings', 'receipt_footer_message')) {
                $table->string('receipt_footer_message')->nullable()->default('¡Gracias por su compra!');
            }
            if (! Schema::hasColumn('pos_modern_settings', 'receipt_format')) {
                $table->string('receipt_format', 16)->default('80mm');
            }
            if (! Schema::hasColumn('pos_modern_settings', 'default_customer_id')) {
                $table->unsignedBigInteger('default_customer_id')->nullable();
            }
            if (! Schema::hasColumn('pos_modern_settings', 'default_payment_method_id')) {
                $table->unsignedBigInteger('default_payment_method_id')->nullable();
            }
            if (! Schema::hasColumn('pos_modern_settings', 'low_stock_threshold')) {
                $table->integer('low_stock_threshold')->default(5);
            }
            if (! Schema::hasColumn('pos_modern_settings', 'ghost_out_of_stock')) {
                $table->boolean('ghost_out_of_stock')->default(true);
            }
            if (! Schema::hasColumn('pos_modern_settings', 'require_admin_for_refunds')) {
                $table->boolean('require_admin_for_refunds')->default(true);
            }
            if (! Schema::hasColumn('pos_modern_settings', 'require_opening_cash')) {
                $table->boolean('require_opening_cash')->default(true);
            }
            if (! Schema::hasColumn('pos_modern_settings', 'require_closing_cash')) {
                $table->boolean('require_closing_cash')->default(true);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pos_modern_settings')) {
            return;
        }

        Schema::table('pos_modern_settings', function (Blueprint $table): void {
            foreach ([
                'receipt_footer_message',
                'receipt_format',
                'default_customer_id',
                'default_payment_method_id',
                'low_stock_threshold',
                'ghost_out_of_stock',
                'require_admin_for_refunds',
                'require_opening_cash',
                'require_closing_cash',
            ] as $col) {
                if (Schema::hasColumn('pos_modern_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
