<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_zret_returns', function (Blueprint $table) {
            $table->id();
            $table->string('zret_number', 30)->unique();
            $table->unsignedBigInteger('booking_id');
            $table->string('reference_type', 10);
            $table->string('reference_number', 100);
            $table->unsignedBigInteger('pull_out_reason_id');
            $table->string('status', 30)->default('filed');
            $table->date('return_date');
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('filed_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status'], 'idx_zret_booking_status');
            $table->index(['reference_type', 'reference_number'], 'idx_zret_reference');
            $table->index(['status', 'return_date'], 'idx_zret_status_date');
            $table->foreign('booking_id', 'fk_zret_booking')
                ->references('id')->on('tbl_bookings')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('pull_out_reason_id', 'fk_zret_pullout_reason')
                ->references('id')->on('tbl_pull_out_reasons')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('created_by', 'fk_zret_created_by')
                ->references('id')->on('tbl_users')
                ->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('tbl_zret_return_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zret_return_id');
            $table->unsignedBigInteger('booking_item_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('original_quantity', 18, 3);
            $table->decimal('return_quantity', 18, 3);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['zret_return_id', 'booking_item_id'], 'uq_zret_booking_item');
            $table->index('booking_item_id', 'idx_zret_items_booking_item');
            $table->index('product_id', 'idx_zret_items_product');
            $table->foreign('zret_return_id', 'fk_zret_items_zret')
                ->references('id')->on('tbl_zret_returns')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('booking_item_id', 'fk_zret_items_booking_item')
                ->references('id')->on('tbl_booking_items')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('product_id', 'fk_zret_items_product')
                ->references('id')->on('tbl_products')
                ->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::table('tbl_poa', function (Blueprint $table) {
            $table->unsignedBigInteger('zret_return_id')->nullable()->after('replacement_id');
            $table->unique('zret_return_id', 'uq_poa_zret_return');
            $table->foreign('zret_return_id', 'fk_poa_zret_return')
                ->references('id')->on('tbl_zret_returns')
                ->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_poa', function (Blueprint $table) {
            $table->dropForeign('fk_poa_zret_return');
            $table->dropUnique('uq_poa_zret_return');
            $table->dropColumn('zret_return_id');
        });

        Schema::dropIfExists('tbl_zret_return_items');
        Schema::dropIfExists('tbl_zret_returns');
    }
};
