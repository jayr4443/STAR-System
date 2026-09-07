<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The `v_booking_list` view never included an `items_count` column, even
     * though booking-list.blade.php reads `$booking->items_count`. Missing
     * column -> always falls back to 0 via the `?? 0` in the blade view.
     *
     * This recreates the view with the count added via the existing
     * `fn_booking_item_count()` function (already used elsewhere in the app,
     * e.g. BookingList::getBookingItemCount()), so the counting logic stays
     * in one place instead of being reimplemented inline here.
     */
    public function up(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_booking_list`');
        DB::unprepared("
            CREATE VIEW `v_booking_list` AS
            SELECT b.id, b.so_number, b.do_number, tp.pillar_key AS pillar,
                   sold.bp_code AS sold_to, sold.name AS sold_to_name,
                   COALESCE(ship.bp_code, sold.bp_code) AS ship_to, COALESCE(ship.name, sold.name) AS ship_to_name,
                   b.status, b.validation_status, b.booked_at, b.created_at, b.updated_at, b.created_by,
                   b.customer_id, b.ship_to_customer_id, b.pillar_id, b.notes,
                   u.name AS creator_name, tp.pillar_name AS pillar_name,
                   fn_booking_item_count(b.id) AS items_count
            FROM tbl_bookings b
            LEFT JOIN tbl_users u ON u.id = b.created_by
            LEFT JOIN tbl_pillars tp ON tp.id = b.pillar_id
            LEFT JOIN tbl_customers sold ON sold.id = b.customer_id
            LEFT JOIN tbl_customers ship ON ship.id = b.ship_to_customer_id
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_booking_list`');
        DB::unprepared("
            CREATE VIEW `v_booking_list` AS
            SELECT b.id, b.so_number, b.do_number, tp.pillar_key AS pillar,
                   sold.bp_code AS sold_to, sold.name AS sold_to_name,
                   COALESCE(ship.bp_code, sold.bp_code) AS ship_to, COALESCE(ship.name, sold.name) AS ship_to_name,
                   b.status, b.validation_status, b.booked_at, b.created_at, b.updated_at, b.created_by,
                   b.customer_id, b.ship_to_customer_id, b.pillar_id, b.notes,
                   u.name AS creator_name, tp.pillar_name AS pillar_name
            FROM tbl_bookings b
            LEFT JOIN tbl_users u ON u.id = b.created_by
            LEFT JOIN tbl_pillars tp ON tp.id = b.pillar_id
            LEFT JOIN tbl_customers sold ON sold.id = b.customer_id
            LEFT JOIN tbl_customers ship ON ship.id = b.ship_to_customer_id
        ");
    }
};
