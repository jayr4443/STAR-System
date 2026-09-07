<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

/**
 * Adds a normalized home for the uploaded SAP Scrap (MB51) row data.
 *
 * Today every column from the uploaded file is squashed into ONE json text
 * field: tbl_booking_items.scrap_metadata. That column is left untouched
 * (still written on save, still used by the "▼ SAP" panel on the Create
 * Sales Document screen) so nothing breaks.
 *
 * This migration adds:
 *   - tbl_booking_item_scrap_details: one row per original MB51 column,
 *     so it can be queried/filtered/reported on instead of being locked
 *     inside a JSON blob.
 *   - v_booking_item_scrap_details: a convenience view joining those rows
 *     back to their booking / item / material for reporting.
 *   - sp_get_booking_scrap_details(p_booking_id): fetches every scrap
 *     column for every item on a booking, grouped for easy display —
 *     this is what powers the "SAP Scrap Details" dropdown in All Bookings.
 *   - sp_get_booking_item_scrap_details(p_booking_item_id): same, scoped
 *     to a single line item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_booking_item_scrap_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_item_id');
            $table->string('column_name', 191);
            $table->text('column_value')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0)
                ->comment('Preserves the original MB51 column order for display');
            $table->timestamps();

            $table->unique(['booking_item_id', 'column_name'], 'tbl_bisd_item_column_unique');
            $table->index('booking_item_id', 'tbl_bisd_booking_item_id_index');
            $table->index('column_name', 'tbl_bisd_column_name_index');

            $table->foreign('booking_item_id', 'tbl_bisd_booking_item_id_foreign')
                ->references('id')->on('tbl_booking_items')
                ->onDelete('cascade');
        });

        DB::unprepared('DROP VIEW IF EXISTS `v_booking_item_scrap_details`');
        DB::unprepared("
            CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_booking_item_scrap_details` AS
            SELECT
                d.id,
                d.booking_item_id,
                bi.booking_id,
                b.so_number,
                b.do_number,
                bi.item_number,
                p.material_code,
                p.material_description,
                d.column_name,
                d.column_value,
                d.sort_order
            FROM tbl_booking_item_scrap_details d
            JOIN tbl_booking_items bi ON bi.id = d.booking_item_id
            JOIN tbl_bookings b ON b.id = bi.booking_id
            LEFT JOIN tbl_products p ON p.id = bi.product_id
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_get_booking_scrap_details`');
        DB::unprepared("
            CREATE PROCEDURE `sp_get_booking_scrap_details`(IN p_booking_id BIGINT)
            BEGIN
                SELECT
                    bi.id AS booking_item_id,
                    bi.item_number,
                    p.material_code,
                    p.material_description,
                    d.column_name,
                    d.column_value,
                    d.sort_order
                FROM tbl_booking_items bi
                JOIN tbl_booking_item_scrap_details d ON d.booking_item_id = bi.id
                LEFT JOIN tbl_products p ON p.id = bi.product_id
                WHERE bi.booking_id = p_booking_id
                ORDER BY bi.item_number, d.sort_order;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_get_booking_item_scrap_details`');
        DB::unprepared("
            CREATE PROCEDURE `sp_get_booking_item_scrap_details`(IN p_booking_item_id BIGINT)
            BEGIN
                SELECT
                    d.column_name,
                    d.column_value,
                    d.sort_order
                FROM tbl_booking_item_scrap_details d
                WHERE d.booking_item_id = p_booking_item_id
                ORDER BY d.sort_order;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_get_booking_item_scrap_details`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_get_booking_scrap_details`');
        DB::unprepared('DROP VIEW IF EXISTS `v_booking_item_scrap_details`');
        Schema::dropIfExists('tbl_booking_item_scrap_details');
    }
};