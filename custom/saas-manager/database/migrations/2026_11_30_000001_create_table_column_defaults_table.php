<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('central')->hasTable('saas_table_column_defaults')) {
            return;
        }

        Schema::connection('central')->create('saas_table_column_defaults', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('table_key');
            $table->string('table_label')->nullable();
            $table->json('columns_state');
            $table->boolean('was_reordered')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'table_key']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('saas_table_column_defaults');
    }
};
