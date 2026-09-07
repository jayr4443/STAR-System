<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tbl_poa_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('poa_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 18, 3)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index('poa_id', 'idx_poa_items_poa_id');
            $table->index('product_id', 'idx_poa_items_product_id');
            $table->foreign('poa_id', 'fk_poa_items_poa')
                ->references('id')
                ->on('tbl_poa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_poa_items');
    }
};
