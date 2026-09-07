<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_zret_returns', function (Blueprint $table) {
            $table->unsignedBigInteger('assigned_to')->nullable()->after('created_by');
            $table->unsignedBigInteger('assigned_by')->nullable()->after('assigned_to');
            $table->timestamp('assigned_at')->nullable()->after('assigned_by');

            $table->index(['assigned_to', 'status'], 'idx_zret_assignee_status');
            $table->foreign('assigned_to', 'fk_zret_assigned_to')->references('id')->on('tbl_users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('assigned_by', 'fk_zret_assigned_by')->references('id')->on('tbl_users')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::table('tbl_goods_return_slips', function (Blueprint $table) {
            $table->string('receipt_outcome', 30)->default('pending')->after('status');
            $table->boolean('has_exceptions')->default(false)->after('receipt_outcome');
            $table->text('exception_summary')->nullable()->after('has_exceptions');
            $table->index(['receipt_outcome', 'has_exceptions'], 'idx_grs_receipt_exceptions');
        });

        Schema::create('tbl_credit_memos', function (Blueprint $table) {
            $table->id();
            $table->string('credit_memo_number', 30)->unique();
            $table->unsignedBigInteger('zret_return_id')->unique();
            $table->unsignedBigInteger('grs_id')->unique();
            $table->unsignedBigInteger('booking_id');
            $table->string('status', 20)->default('draft');
            $table->date('memo_date');
            $table->string('sap_reference_number', 100)->nullable()->unique();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'memo_date'], 'idx_credit_memo_status_date');
            $table->foreign('zret_return_id', 'fk_credit_memo_zret')->references('id')->on('tbl_zret_returns')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('grs_id', 'fk_credit_memo_grs')->references('id')->on('tbl_goods_return_slips')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('booking_id', 'fk_credit_memo_booking')->references('id')->on('tbl_bookings')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('created_by', 'fk_credit_memo_creator')->references('id')->on('tbl_users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('completed_by', 'fk_credit_memo_completer')->references('id')->on('tbl_users')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('tbl_credit_memo_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('credit_memo_id');
            $table->unsignedBigInteger('zret_return_item_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('received_quantity', 18, 3)->default(0);
            $table->decimal('credit_quantity', 18, 3)->default(0);
            $table->decimal('unit_value', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['credit_memo_id', 'zret_return_item_id'], 'uq_credit_memo_zret_item');
            $table->index('product_id', 'idx_credit_memo_item_product');
            $table->foreign('credit_memo_id', 'fk_credit_memo_item_memo')->references('id')->on('tbl_credit_memos')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('zret_return_item_id', 'fk_credit_memo_item_zret')->references('id')->on('tbl_zret_return_items')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('product_id', 'fk_credit_memo_item_product')->references('id')->on('tbl_products')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_credit_memo_items');
        Schema::dropIfExists('tbl_credit_memos');

        Schema::table('tbl_goods_return_slips', function (Blueprint $table) {
            $table->dropIndex('idx_grs_receipt_exceptions');
            $table->dropColumn(['receipt_outcome', 'has_exceptions', 'exception_summary']);
        });

        Schema::table('tbl_zret_returns', function (Blueprint $table) {
            $table->dropForeign('fk_zret_assigned_to');
            $table->dropForeign('fk_zret_assigned_by');
            $table->dropIndex('idx_zret_assignee_status');
            $table->dropColumn(['assigned_to', 'assigned_by', 'assigned_at']);
        });
    }
};
