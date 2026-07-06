<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aging AR — Delivery Tagging (2026-07-06)
 *
 * Adds a one-click "Tag as Delivered" action to Aging AR rows.
 *
 * Business rule (as requested by CMCU):
 *   - A row can be tagged "Delivered" at any time.
 *   - The instant it's tagged, the aging clock RESTARTS from that moment —
 *     `delivered_at` becomes the new baseline date for Age / Days Over /
 *     bucket, in place of the original `invoice_date`.
 *   - If a row is tagged again later (re-delivery / correction), the clock
 *     restarts again from the new `delivered_at`. This mirrors the existing
 *     real-time "live" ticking already used for Days Over.
 *   - Untagged rows behave exactly as before (baseline = invoice_date).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_aging', function (Blueprint $table) {
            $table->boolean('is_delivered')->default(false)->after('delivery_order_no')
                ->comment('True once this row has been tagged as Delivered by CMCU');
            $table->dateTime('delivered_at')->nullable()->after('is_delivered')
                ->comment('Baseline date/time for Age/Days Over once tagged Delivered; resets on re-tag');
            $table->foreignId('delivered_by')->nullable()->after('delivered_at')
                ->constrained('tbl_users')->nullOnDelete()
                ->comment('User who last tagged this row as Delivered');
        });

        // ══════════════════════════════════════════════════════════════
        // sp_recalculate_aging — re-created so the baseline date used for
        // Age / Days Over / bucket is delivered_at when the row is tagged
        // Delivered, and invoice_date otherwise. Everything else unchanged.
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_recalculate_aging`');
        DB::unprepared("
        CREATE PROCEDURE `sp_recalculate_aging`()
            COMMENT 'Recomputes age/days_over/bucket for all active aging rows against CURDATE(), using delivered_at as the baseline once a row is tagged Delivered'
        BEGIN
            UPDATE tbl_aging
            SET
                age        = DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)),
                days_over  = GREATEST(0, DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED)),
                aging_bucket = fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED))),
                not_yet_due    = IF(DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED) <= 0, remaining_amount, 0),
                bucket_1_15    = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED))) = '1 TO 15',  remaining_amount, 0),
                bucket_16_30   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED))) = '16 TO 30', remaining_amount, 0),
                bucket_31_45   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED))) = '31 TO 45', remaining_amount, 0),
                bucket_46_60   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED))) = '46 TO 60', remaining_amount, 0),
                bucket_61_plus = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED))) = '61 AND ABOVE', remaining_amount, 0),
                notified_overdue = IF(DATEDIFF(CURDATE(), IF(is_delivered = 1 AND delivered_at IS NOT NULL, DATE(delivered_at), invoice_date)) - CAST(terms_days AS SIGNED) <= 0, 0, notified_overdue)
            WHERE is_active = 1 AND invoice_date IS NOT NULL;
        END");

        // ══════════════════════════════════════════════════════════════
        // sp_tag_aging_delivered — the one action the UI calls. Stamps/
        // re-stamps delivered_at = NOW(), then immediately recalculates so
        // the row reflects the new baseline right away (no waiting for the
        // hourly job).
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_tag_aging_delivered`');
        DB::unprepared("
        CREATE PROCEDURE `sp_tag_aging_delivered`(IN p_aging_id BIGINT, IN p_user_id BIGINT)
            COMMENT 'Tags (or re-tags) an aging row as Delivered and restarts its Days Over clock from now'
        BEGIN
            UPDATE tbl_aging
            SET is_delivered = 1,
                delivered_at = NOW(),
                delivered_by = p_user_id,
                updated_at = NOW()
            WHERE id = p_aging_id;

            UPDATE tbl_aging
            SET
                age = 0,
                days_over = 0,
                aging_bucket = 'NOT YET DUE',
                not_yet_due = remaining_amount,
                bucket_1_15 = 0, bucket_16_30 = 0, bucket_31_45 = 0, bucket_46_60 = 0, bucket_61_plus = 0,
                notified_overdue = 0
            WHERE id = p_aging_id;
        END");

        // ══════════════════════════════════════════════════════════════
        // v_aging_detail — re-created to expose delivery tag fields.
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP VIEW IF EXISTS `v_aging_detail`');
        DB::unprepared("
        CREATE VIEW `v_aging_detail` AS
        SELECT
            a.id, a.bp_code, a.customer_id,
            COALESCE(c.name, a.customer_name)   AS customer_name,
            a.special_gl, a.invoice_no, a.invoice_date, a.terms_days, a.age, a.days_over, a.aging_bucket,
            a.not_yet_due, a.bucket_1_15, a.bucket_16_30, a.bucket_31_45, a.bucket_46_60, a.bucket_61_plus,
            a.remaining_amount, a.original_invoice_amount,
            p.pillar_name, p.pillar_number,
            a.profit_center, a.profit_center_desc,
            a.salesman_code, a.salesman_name, a.team, a.assignment_field, a.company_code,
            a.original_invoice, a.orig_invoice_date, a.delivery_order_no,
            a.text_remarks, a.reference, a.entry,
            a.is_delivered, a.delivered_at, du.name AS delivered_by_name,
            a.booking_id, a.source,
            b.so_number, b.do_number AS booking_do_number, b.status AS booking_status, b.completed_at,
            a.is_active, a.notified_overdue, a.created_at, a.updated_at
        FROM tbl_aging a
        LEFT JOIN tbl_customers c ON c.id = a.customer_id
        LEFT JOIN tbl_pillars p ON p.id = a.pillar_id
        LEFT JOIN tbl_bookings b ON b.id = a.booking_id
        LEFT JOIN tbl_users du ON du.id = a.delivered_by
        WHERE a.is_active = 1");
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_aging_detail`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_tag_aging_delivered`');

        Schema::table('tbl_aging', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivered_by');
            $table->dropColumn(['is_delivered', 'delivered_at']);
        });

        // Restore the previous sp_recalculate_aging (without delivery baseline).
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_recalculate_aging`');
        DB::unprepared("
        CREATE PROCEDURE `sp_recalculate_aging`()
        BEGIN
            UPDATE tbl_aging
            SET
                age        = DATEDIFF(CURDATE(), invoice_date),
                days_over  = GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED)),
                aging_bucket = fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED)))
            WHERE is_active = 1 AND invoice_date IS NOT NULL;
        END");

        // Restore the previous v_aging_detail (without delivery fields).
        DB::unprepared('DROP VIEW IF EXISTS `v_aging_detail`');
        DB::unprepared("
        CREATE VIEW `v_aging_detail` AS
        SELECT
            a.id, a.bp_code, a.customer_id,
            COALESCE(c.name, a.customer_name)   AS customer_name,
            a.invoice_no, a.invoice_date, a.terms_days, a.age, a.days_over, a.aging_bucket,
            a.not_yet_due, a.bucket_1_15, a.bucket_16_30, a.bucket_31_45, a.bucket_46_60, a.bucket_61_plus,
            a.remaining_amount, a.original_invoice_amount,
            p.pillar_name, p.pillar_number,
            a.salesman_name, a.team, a.company_code, a.delivery_order_no,
            a.booking_id, a.source,
            b.so_number, b.do_number AS booking_do_number, b.status AS booking_status, b.completed_at,
            a.is_active, a.notified_overdue, a.created_at, a.updated_at
        FROM tbl_aging a
        LEFT JOIN tbl_customers c ON c.id = a.customer_id
        LEFT JOIN tbl_pillars p ON p.id = a.pillar_id
        LEFT JOIN tbl_bookings b ON b.id = a.booking_id
        WHERE a.is_active = 1");
    }
};
