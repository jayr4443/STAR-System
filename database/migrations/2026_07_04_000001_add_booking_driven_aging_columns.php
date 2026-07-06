<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Booking-driven Aging AR — schema changes.
 *
 * Problem this solves: previously tbl_aging was 100% manual/Excel-import
 * data with no link back to tbl_bookings, so the AR aging screen never
 * reflected what the DPC actually marked "completed" in the system.
 *
 * From now on:
 *  - tbl_bookings.completed_at is the authoritative "clock start" for a
 *    booking's aging (invoice_date = completed_at). It is set once, the
 *    first time a booking becomes 'completed', and never overwritten by
 *    later edits (so re-saving notes etc. does not reset the aging clock).
 *  - tbl_aging.booking_id links an aging row back to the booking that
 *    produced it. tbl_aging.source tells you whether a row is
 *    'booking' (auto, reflected from a completed booking — read-only in
 *    the UI), 'manual' (typed in by CMCU for invoices that do not exist
 *    in this system), or 'import' (from the Excel upload, ditto).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_bookings') && !Schema::hasColumn('tbl_bookings', 'completed_at')) {
            Schema::table('tbl_bookings', function (Blueprint $table) {
                $table->timestamp('completed_at')->nullable()->after('booked_at')
                    ->comment('Set once, the first time status becomes completed. Drives Aging AR invoice_date.');
            });

            // Backfill: for bookings that are already completed, use updated_at
            // as the best available approximation of when they were completed.
            DB::statement("
                UPDATE tbl_bookings
                SET completed_at = updated_at
                WHERE status = 'completed' AND completed_at IS NULL
            ");
        }

        if (Schema::hasTable('tbl_aging')) {
            Schema::table('tbl_aging', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_aging', 'booking_id')) {
                    $table->foreignId('booking_id')->nullable()->after('id')
                        ->constrained('tbl_bookings')->nullOnDelete()
                        ->comment('Set when this row was auto-generated from a completed booking');
                }
                if (!Schema::hasColumn('tbl_aging', 'source')) {
                    $table->string('source', 20)->default('manual')->after('booking_id')
                        ->comment('booking = auto-reflected from tbl_bookings | manual = typed by CMCU | import = Excel upload');
                }
            });

            DB::statement("ALTER TABLE tbl_aging ADD UNIQUE KEY uq_aging_booking (booking_id)");
            DB::statement("UPDATE tbl_aging SET source = 'manual' WHERE source IS NULL");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_aging')) {
            Schema::table('tbl_aging', function (Blueprint $table) {
                if (Schema::hasColumn('tbl_aging', 'booking_id')) {
                    $table->dropUnique('uq_aging_booking');
                    $table->dropConstrainedForeignId('booking_id');
                }
                if (Schema::hasColumn('tbl_aging', 'source')) {
                    $table->dropColumn('source');
                }
            });
        }

        if (Schema::hasTable('tbl_bookings') && Schema::hasColumn('tbl_bookings', 'completed_at')) {
            Schema::table('tbl_bookings', function (Blueprint $table) {
                $table->dropColumn('completed_at');
            });
        }
    }
};
