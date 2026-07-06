<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Removed unused/bypassed database objects.
         *
         * These are not called by the current PHP application code.
         * Keeping them creates migration noise and can break future schema changes,
         * especially old pillar sync routines that depend on removed duplicate
         * pillar_name / pillar columns.
         */
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sync_pillar_keys');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sync_pillar_names');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_validate_booking_discounts');

        DB::unprepared('DROP FUNCTION IF EXISTS fn_discount_is_valid');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_price_is_effective');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_pillar_name');

        DB::unprepared('DROP VIEW IF EXISTS v_active_customers');
    }

    public function down(): void
    {
        /*
         * Intentionally left empty.
         *
         * These objects were removed because they are unused in the current codebase.
         * If one is needed again later, recreate it in a new migration with updated
         * schema-safe logic.
         */
    }
};
