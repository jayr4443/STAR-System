<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stored function, stored procedures, and views for the CMCU Aging module.
 * Follows the same pattern as 2026_06_20_100001_add_sp_fn_views_and_performance.php
 */
return new class extends Migration
{
    public function up(): void
    {
        // ══════════════════════════════════════════════════════════════
        // 1. STORED FUNCTION — bucket classification
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP FUNCTION IF EXISTS `fn_aging_bucket`');
        DB::unprepared("
        CREATE FUNCTION `fn_aging_bucket`(days_over INT) RETURNS VARCHAR(20)
            DETERMINISTIC
            COMMENT 'Classifies days-past-due into the standard AR aging buckets'
        BEGIN
            IF days_over <= 0 THEN RETURN 'NOT YET DUE';
            ELSEIF days_over BETWEEN 1 AND 15 THEN RETURN '1 TO 15';
            ELSEIF days_over BETWEEN 16 AND 30 THEN RETURN '16 TO 30';
            ELSEIF days_over BETWEEN 31 AND 45 THEN RETURN '31 TO 45';
            ELSEIF days_over BETWEEN 46 AND 60 THEN RETURN '46 TO 60';
            ELSE RETURN '61 AND ABOVE';
            END IF;
        END");

        // ══════════════════════════════════════════════════════════════
        // 2. STORED PROCEDURE — reflected maintenance / daily recalculation
        //    Recomputes AGE, DAYS_OVER, AGING_BUCKET and re-slots the
        //    REMAINING_AMOUNT into the correct bucket column for every
        //    active aging row, based on invoice_date + terms_days vs today.
        //    This is what "starts the aging" the day after a booking's
        //    payment-terms window (e.g. 30 days) elapses.
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_recalculate_aging`');
        DB::unprepared("
        CREATE PROCEDURE `sp_recalculate_aging`()
            COMMENT 'Recomputes age/days_over/bucket for all active aging rows against CURDATE()'
        BEGIN
            UPDATE tbl_aging
            SET
                age        = DATEDIFF(CURDATE(), invoice_date),
                days_over  = GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - terms_days),
                aging_bucket = fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - terms_days)),
                not_yet_due    = IF(DATEDIFF(CURDATE(), invoice_date) - terms_days <= 0, remaining_amount, 0),
                bucket_1_15    = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - terms_days)) = '1 TO 15',  remaining_amount, 0),
                bucket_16_30   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - terms_days)) = '16 TO 30', remaining_amount, 0),
                bucket_31_45   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - terms_days)) = '31 TO 45', remaining_amount, 0),
                bucket_46_60   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - terms_days)) = '46 TO 60', remaining_amount, 0),
                bucket_61_plus = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - terms_days)) = '61 AND ABOVE', remaining_amount, 0),
                notified_overdue = IF(DATEDIFF(CURDATE(), invoice_date) - terms_days <= 0, 0, notified_overdue)
            WHERE is_active = 1 AND invoice_date IS NOT NULL;
        END");

        // ══════════════════════════════════════════════════════════════
        // 3. STORED PROCEDURE — manual/import upsert (used by the CMCU
        //    Aging Livewire screen and the Excel importer)
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_upsert_aging_row`');
        DB::unprepared("
        CREATE PROCEDURE `sp_upsert_aging_row`(
            IN p_bp_code BIGINT,
            IN p_customer_id BIGINT,
            IN p_customer_name VARCHAR(255),
            IN p_invoice_no VARCHAR(50),
            IN p_invoice_date DATE,
            IN p_terms_days INT,
            IN p_remaining_amount DECIMAL(15,2),
            IN p_original_invoice_amount DECIMAL(15,2),
            IN p_pillar_id BIGINT,
            IN p_salesman_name VARCHAR(150),
            IN p_upload_batch_id BIGINT,
            IN p_uploaded_by BIGINT,
            OUT p_aging_id BIGINT
        )
            COMMENT 'Upserts a single aging row (manual entry or Excel import) and computes its bucket immediately'
        BEGIN
            DECLARE v_days_over INT;
            DECLARE v_bucket VARCHAR(20);

            SET v_days_over = GREATEST(0, DATEDIFF(CURDATE(), p_invoice_date) - p_terms_days);
            SET v_bucket    = fn_aging_bucket(v_days_over);

            INSERT INTO tbl_aging (
                bp_code, customer_id, customer_name, invoice_no, invoice_date, terms_days,
                age, days_over, aging_bucket,
                not_yet_due, bucket_1_15, bucket_16_30, bucket_31_45, bucket_46_60, bucket_61_plus,
                remaining_amount, original_invoice_amount,
                pillar_id, salesman_name, upload_batch_id, uploaded_by,
                is_active, created_at, updated_at
            ) VALUES (
                p_bp_code, p_customer_id, p_customer_name, p_invoice_no, p_invoice_date, p_terms_days,
                DATEDIFF(CURDATE(), p_invoice_date), v_days_over, v_bucket,
                IF(v_bucket='NOT YET DUE', p_remaining_amount, 0),
                IF(v_bucket='1 TO 15', p_remaining_amount, 0),
                IF(v_bucket='16 TO 30', p_remaining_amount, 0),
                IF(v_bucket='31 TO 45', p_remaining_amount, 0),
                IF(v_bucket='46 TO 60', p_remaining_amount, 0),
                IF(v_bucket='61 AND ABOVE', p_remaining_amount, 0),
                p_remaining_amount, p_original_invoice_amount,
                p_pillar_id, p_salesman_name, p_upload_batch_id, p_uploaded_by,
                1, NOW(), NOW()
            )
            ON DUPLICATE KEY UPDATE
                customer_id = VALUES(customer_id),
                customer_name = VALUES(customer_name),
                invoice_date = VALUES(invoice_date),
                terms_days = VALUES(terms_days),
                age = VALUES(age),
                days_over = VALUES(days_over),
                aging_bucket = VALUES(aging_bucket),
                not_yet_due = VALUES(not_yet_due),
                bucket_1_15 = VALUES(bucket_1_15),
                bucket_16_30 = VALUES(bucket_16_30),
                bucket_31_45 = VALUES(bucket_31_45),
                bucket_46_60 = VALUES(bucket_46_60),
                bucket_61_plus = VALUES(bucket_61_plus),
                remaining_amount = VALUES(remaining_amount),
                original_invoice_amount = VALUES(original_invoice_amount),
                pillar_id = VALUES(pillar_id),
                salesman_name = VALUES(salesman_name),
                updated_at = NOW();

            SET p_aging_id = (SELECT id FROM tbl_aging WHERE invoice_no = p_invoice_no AND bp_code = p_bp_code LIMIT 1);
        END");

        // ══════════════════════════════════════════════════════════════
        // 4. VIEWS — CMCU dashboard + detail table
        // ══════════════════════════════════════════════════════════════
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
            a.is_active, a.notified_overdue, a.created_at, a.updated_at
        FROM tbl_aging a
        LEFT JOIN tbl_customers c ON c.id = a.customer_id
        LEFT JOIN tbl_pillars p ON p.id = a.pillar_id
        WHERE a.is_active = 1");

        DB::unprepared('DROP VIEW IF EXISTS `v_aging_summary`');
        DB::unprepared("
        CREATE VIEW `v_aging_summary` AS
        SELECT
            COALESCE(p.pillar_name, 'Unassigned') AS pillar_name,
            a.aging_bucket,
            COUNT(*) AS invoice_count,
            SUM(a.remaining_amount) AS total_amount
        FROM tbl_aging a
        LEFT JOIN tbl_pillars p ON p.id = a.pillar_id
        WHERE a.is_active = 1
        GROUP BY pillar_name, a.aging_bucket");
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_aging_summary`');
        DB::unprepared('DROP VIEW IF EXISTS `v_aging_detail`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_upsert_aging_row`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_recalculate_aging`');
        DB::unprepared('DROP FUNCTION IF EXISTS `fn_aging_bucket`');
    }
};
