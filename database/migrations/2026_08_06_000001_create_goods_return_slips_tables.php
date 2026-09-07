<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_goods_return_slips', function (Blueprint $table) {
            $table->id();
            $table->string('grs_number', 20)->nullable();
            $table->unsignedBigInteger('poa_id');
            $table->string('status', 20)->default('draft');
            $table->string('warehouse', 100);
            $table->string('warehouse_reference', 100)->nullable();
            $table->string('received_by', 150);
            $table->timestamp('received_at')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique('grs_number', 'uq_grs_number');
            $table->unique('poa_id', 'uq_grs_poa_id');
            $table->index(['status', 'received_at'], 'idx_grs_status_received');
            $table->foreign('poa_id', 'fk_grs_poa')
                ->references('id')->on('tbl_poa')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('created_by', 'fk_grs_created_by')
                ->references('id')->on('tbl_users')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('approved_by', 'fk_grs_approved_by')
                ->references('id')->on('tbl_users')
                ->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('tbl_goods_return_slip_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('goods_return_slip_id');
            $table->unsignedBigInteger('poa_item_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('expected_quantity', 18, 3)->default(0);
            $table->decimal('received_quantity', 18, 3)->default(0);
            $table->string('item_condition', 30)->default('Good');
            $table->string('disposition', 50)->default('Return to stock');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(
                ['goods_return_slip_id', 'poa_item_id'],
                'uq_grs_item_poa_item'
            );
            $table->index('product_id', 'idx_grs_items_product');
            $table->foreign('goods_return_slip_id', 'fk_grs_items_grs')
                ->references('id')->on('tbl_goods_return_slips')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('poa_item_id', 'fk_grs_items_poa_item')
                ->references('id')->on('tbl_poa_items')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('product_id', 'fk_grs_items_product')
                ->references('id')->on('tbl_products')
                ->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_goods_return_slip_items');
        Schema::dropIfExists('tbl_goods_return_slips');
    }
};
