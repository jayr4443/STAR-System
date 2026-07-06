<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->index(['status', 'updated_at'], 'idx_bookings_status_updated');
        });

        Schema::table('tbl_logs', function (Blueprint $table) {
            $table->index('created_at', 'idx_logs_created_at');
            $table->index('booking_id', 'idx_logs_booking_id');
            $table->index('performed_by', 'idx_logs_performed_by');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_logs', function (Blueprint $table) {
            $table->dropIndex('idx_logs_created_at');
            $table->dropIndex('idx_logs_booking_id');
            $table->dropIndex('idx_logs_performed_by');
        });

        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->dropIndex('idx_bookings_status_updated');
        });
    }
};