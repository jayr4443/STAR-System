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
        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->text('delete_do_remarks')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->text('cancel_remarks')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();

            $table->foreign('deleted_by')->references('id')->on('tbl_users')->nullOnDelete();
            $table->foreign('cancelled_by')->references('id')->on('tbl_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->dropForeign(['deleted_by']);
            $table->dropForeign(['cancelled_by']);

            $table->dropColumn([
                'deleted_at',
                'cancelled_at',
                'delete_do_remarks',
                'deleted_by',
                'cancel_remarks',
                'cancelled_by',
            ]);
        });
    }
};
