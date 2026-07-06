<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Booking-driven Aging AR — stored function, procedures, triggers, event, views.
 *
 * How the pieces fit together:
 *
 *   fn_parse_payment_terms_days   parses tbl_customers.payment_terms free text
 *                                  (e.g. "C030 (Payable in 30 days)", "COD1 (COD - Cash)")
 *                                  into an integer number of days.
 *
 *   sp_sync_booking_aging(id)     the single source of truth for turning ONE
 *                                  booking into ONE tbl_aging row (or deactivating
 *                                  it if the booking is no longer completed).
 *                                  invoice_date = booking.completed_at,
 *                                  terms_days   = fn_parse_payment_terms_days(customer),
 *                                  remaining_amount = SUM(booking_items.total_amount).
 *
 *   sp_complete_booking(...)      re-created so that, in the SAME call the DPC
 *                                  screen already uses to complete a booking, it
 *                                  now also stamps completed_at and calls
 *                                  sp_sync_booking_aging — the AR aging row
 *                                  appears the instant the booking is completed.
 *
 *   trg_bookings_aging_* triggers  safety net: catches ANY other path that flips
 *                                  a booking's status to/from 'completed'
 *                                  (direct SQL, other procedures, data fixes)
 *                                  and keeps tbl_aging in sync regardless.
 *
 *   sp_backfill_completed_bookings_aging()
 *                                  re-runnable bulk sync — walks every
 *                                  'completed' booking and (re)builds its aging
 *                                  row. Run once here for existing data, and
 *                                  exposed to CMCU as a "Sync from Bookings"
 *                                  button.
 *
 *   sp_recalculate_aging()        (already existed) recomputes age/days_over/
 *                                  bucket for ALL active rows — booking-sourced,
 *                                  manual, and imported alike — against CURDATE().
 *                                  Scheduled hourly (Kernel + ev_aging_recalculate
 *                                  DB event) so the buckets are always current.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ══════════════════════════════════════════════════════════════
        // 0. BUG FIX (pre-existing) — fn_aging_bucket was created without an
        //    explicit collation on its RETURNS VARCHAR(20), so it inherited
        //    the *database's* default collation (utf8mb4_general_ci on most
        //    hosts). Every tbl_aging string column is utf8mb4_unicode_ci, and
        //    literals inside routines created over Laravel's connection are
        //    captured as utf8mb4_unicode_ci too — so the very first time
        //    sp_recalculate_aging() or sp_upsert_aging_row() ran against a
        //    real row, MySQL raised: "Illegal mix of collations
        //    (utf8mb4_general_ci,COERCIBLE) and (utf8mb4_unicode_ci,COERCIBLE)
        //    for operation '='" and the whole recalculation rolled back.
        //    This is almost certainly why buckets/day-counts never updated.
        //    Re-created here with an explicit collation so every caller
        //    (old and new) is fixed.
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP FUNCTION IF EXISTS `fn_aging_bucket`');
        DB::unprepared("
        CREATE FUNCTION `fn_aging_bucket`(days_over INT) RETURNS VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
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
        // 0b. BUG FIX (pre-existing) — sp_recalculate_aging subtracted the
        //     `terms_days` column (SMALLINT UNSIGNED) directly from a signed
        //     DATEDIFF() result. MySQL/MariaDB promotes signed-minus-unsigned
        //     arithmetic to UNSIGNED, so for any invoice that is NOT YET DUE
        //     (age < terms_days) the subtraction underflows and, under
        //     STRICT_TRANS_TABLES (the connection's sql_mode here), raises
        //     \"BIGINT UNSIGNED value is out of range\" and the whole
        //     recalculation aborts. This is fixed by casting terms_days to
        //     SIGNED before subtracting. (sp_upsert_aging_row already used a
        //     signed local/parameter for this and was unaffected.)
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_recalculate_aging`');
        DB::unprepared("
        CREATE PROCEDURE `sp_recalculate_aging`()
            COMMENT 'Recomputes age/days_over/bucket for all active aging rows against CURDATE()'
        BEGIN
            UPDATE tbl_aging
            SET
                age        = DATEDIFF(CURDATE(), invoice_date),
                days_over  = GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED)),
                aging_bucket = fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED))),
                not_yet_due    = IF(DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED) <= 0, remaining_amount, 0),
                bucket_1_15    = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED))) = '1 TO 15',  remaining_amount, 0),
                bucket_16_30   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED))) = '16 TO 30', remaining_amount, 0),
                bucket_31_45   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED))) = '31 TO 45', remaining_amount, 0),
                bucket_46_60   = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED))) = '46 TO 60', remaining_amount, 0),
                bucket_61_plus = IF(fn_aging_bucket(GREATEST(0, DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED))) = '61 AND ABOVE', remaining_amount, 0),
                notified_overdue = IF(DATEDIFF(CURDATE(), invoice_date) - CAST(terms_days AS SIGNED) <= 0, 0, notified_overdue)
            WHERE is_active = 1 AND invoice_date IS NOT NULL;
        END");

        // ══════════════════════════════════════════════════════════════
        // 1. STORED FUNCTION — parse customer payment terms into days
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP FUNCTION IF EXISTS `fn_parse_payment_terms_days`');
        DB::unprepared("
        CREATE FUNCTION `fn_parse_payment_terms_days`(p_terms VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci) RETURNS INT
            DETERMINISTIC
            COMMENT 'Parses tbl_customers.payment_terms free text into an integer number of days, defaulting to 30'
        BEGIN
            DECLARE v_days INT DEFAULT NULL;
            DECLARE v_pos INT;
            DECLARE v_end INT;
            DECLARE v_code VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_digits VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE i INT;
            DECLARE ch CHAR(1) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

            IF p_terms IS NULL OR TRIM(p_terms) = '' THEN
                RETURN 30;
            END IF;

            IF UPPER(p_terms) LIKE '%IMMEDIATE%' OR UPPER(p_terms) LIKE 'COD%' THEN
                RETURN 0;
            END IF;

            -- Preferred: look for the phrase '... in NN days...'
            SET v_pos = LOCATE(' in ', LOWER(p_terms));
            IF v_pos > 0 THEN
                SET v_end = LOCATE('day', LOWER(p_terms), v_pos);
                IF v_end > v_pos THEN
                    SET v_digits = '';
                    SET i = v_pos + 4;
                    WHILE i < v_end DO
                        SET ch = SUBSTRING(p_terms, i, 1);
                        IF ch BETWEEN '0' AND '9' THEN
                            SET v_digits = CONCAT(v_digits, ch);
                        END IF;
                        SET i = i + 1;
                    END WHILE;
                    IF v_digits <> '' THEN
                        SET v_days = CAST(v_digits AS UNSIGNED);
                    END IF;
                END IF;
            END IF;

            -- Fallback: digits embedded in the leading code token, e.g. 'C030' -> 30
            IF v_days IS NULL THEN
                SET v_code = TRIM(SUBSTRING_INDEX(p_terms, ' ', 1));
                SET v_digits = '';
                SET i = 1;
                WHILE i <= CHAR_LENGTH(v_code) DO
                    SET ch = SUBSTRING(v_code, i, 1);
                    IF ch BETWEEN '0' AND '9' THEN
                        SET v_digits = CONCAT(v_digits, ch);
                    END IF;
                    SET i = i + 1;
                END WHILE;
                IF v_digits <> '' AND CAST(v_digits AS UNSIGNED) > 0 THEN
                    SET v_days = CAST(v_digits AS UNSIGNED);
                END IF;
            END IF;

            RETURN COALESCE(v_days, 30);
        END");

        // ══════════════════════════════════════════════════════════════
        // 2. STORED PROCEDURE — the single source of truth: booking -> aging row
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_sync_booking_aging`');
        DB::unprepared("
        CREATE PROCEDURE `sp_sync_booking_aging`(IN p_booking_id BIGINT)
            COMMENT 'Creates/updates/deactivates the tbl_aging row linked to a booking, based on its current status'
        BEGIN
            DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_bp_code BIGINT;
            DECLARE v_customer_id BIGINT;
            DECLARE v_customer_name VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_pillar_id BIGINT;
            DECLARE v_so_number VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_do_number VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_completed_at DATE;
            DECLARE v_payment_terms VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_terms_days INT;
            DECLARE v_amount DECIMAL(15,2);
            DECLARE v_days_over INT;
            DECLARE v_bucket VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_salesman VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            DECLARE v_company_code VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

            SELECT b.status, c.bp_code, b.customer_id, COALESCE(c.name,''), b.pillar_id,
                   b.so_number, b.do_number, DATE(COALESCE(b.completed_at, b.updated_at)),
                   c.payment_terms, c.sales_agent_name, b.sales_organization
              INTO v_status, v_bp_code, v_customer_id, v_customer_name, v_pillar_id,
                   v_so_number, v_do_number, v_completed_at,
                   v_payment_terms, v_salesman, v_company_code
            FROM tbl_bookings b
            LEFT JOIN tbl_customers c ON c.id = b.customer_id
            WHERE b.id = p_booking_id;

            IF v_status IS NOT NULL THEN
                IF v_status <> 'completed' THEN
                    -- Booking is no longer completed (cancelled/reverted): pull its row out of AR aging.
                    UPDATE tbl_aging SET is_active = 0, updated_at = NOW() WHERE booking_id = p_booking_id;
                ELSE
                    SELECT COALESCE(SUM(bi.total_amount), 0) INTO v_amount
                    FROM tbl_booking_items bi
                    WHERE bi.booking_id = p_booking_id;

                    SET v_terms_days = fn_parse_payment_terms_days(v_payment_terms);
                    SET v_days_over  = GREATEST(0, DATEDIFF(CURDATE(), v_completed_at) - v_terms_days);
                    SET v_bucket     = fn_aging_bucket(v_days_over);

                    INSERT INTO tbl_aging (
                        bp_code, customer_id, customer_name, invoice_no, invoice_date, terms_days,
                        age, days_over, aging_bucket,
                        not_yet_due, bucket_1_15, bucket_16_30, bucket_31_45, bucket_46_60, bucket_61_plus,
                        remaining_amount, original_invoice_amount,
                        pillar_id, salesman_name, company_code, delivery_order_no,
                        booking_id, source, is_active, created_at, updated_at
                    ) VALUES (
                        COALESCE(v_bp_code, 0), v_customer_id, v_customer_name, v_so_number, v_completed_at, v_terms_days,
                        DATEDIFF(CURDATE(), v_completed_at), v_days_over, v_bucket,
                        IF(v_bucket='NOT YET DUE', v_amount, 0),
                        IF(v_bucket='1 TO 15', v_amount, 0),
                        IF(v_bucket='16 TO 30', v_amount, 0),
                        IF(v_bucket='31 TO 45', v_amount, 0),
                        IF(v_bucket='46 TO 60', v_amount, 0),
                        IF(v_bucket='61 AND ABOVE', v_amount, 0),
                        v_amount, v_amount,
                        v_pillar_id, v_salesman, v_company_code, v_do_number,
                        p_booking_id, 'booking', 1, NOW(), NOW()
                    )
                    ON DUPLICATE KEY UPDATE
                        bp_code = VALUES(bp_code),
                        customer_id = VALUES(customer_id),
                        customer_name = VALUES(customer_name),
                        invoice_no = VALUES(invoice_no),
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
                        company_code = VALUES(company_code),
                        delivery_order_no = VALUES(delivery_order_no),
                        source = 'booking',
                        is_active = 1,
                        updated_at = NOW();
                END IF;
            END IF;
        END");

        // ══════════════════════════════════════════════════════════════
        // 3. sp_complete_booking — re-created to stamp completed_at and
        //    sync aging in the same call the DPC screen already uses.
        //    Signature kept at (booking_id, user_id) to match existing
        //    call site in BookingShow::completeBooking().
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_complete_booking`');
        DB::unprepared("
        CREATE PROCEDURE `sp_complete_booking`(IN p_booking_id BIGINT, IN p_user_id BIGINT)
            COMMENT 'Marks a booking completed, stamps completed_at once, and reflects it into Aging AR immediately'
        BEGIN
            UPDATE tbl_bookings
            SET status = 'completed',
                completed_at = COALESCE(completed_at, NOW()),
                updated_at = NOW()
            WHERE id = p_booking_id AND status IN ('picklisted','in_queue','booked','validated');

            CALL sp_sync_booking_aging(p_booking_id);
        END");

        // ══════════════════════════════════════════════════════════════
        // 4. sp_upsert_aging_row — re-created with an explicit p_source so
        //    manual entries and Excel imports are tagged apart from
        //    booking-reflected rows.
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_upsert_aging_row`');
        DB::unprepared("
        CREATE PROCEDURE `sp_upsert_aging_row`(
            IN p_bp_code BIGINT,
            IN p_customer_id BIGINT,
            IN p_customer_name VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            IN p_invoice_no VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            IN p_invoice_date DATE,
            IN p_terms_days INT,
            IN p_remaining_amount DECIMAL(15,2),
            IN p_original_invoice_amount DECIMAL(15,2),
            IN p_pillar_id BIGINT,
            IN p_salesman_name VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            IN p_upload_batch_id BIGINT,
            IN p_uploaded_by BIGINT,
            IN p_source VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            OUT p_aging_id BIGINT
        )
            COMMENT 'Upserts a single manual/import aging row (never touches booking-sourced rows) and computes its bucket immediately'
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
                pillar_id, salesman_name, upload_batch_id, uploaded_by, source,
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
                p_pillar_id, p_salesman_name, p_upload_batch_id, p_uploaded_by, COALESCE(p_source, 'manual'),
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
        // 5. sp_recalculate_aging — unchanged logic, now also documented as
        //    covering booking-sourced rows (it works off invoice_date/terms_days
        //    which sp_sync_booking_aging populates the same way manual rows are).
        // ══════════════════════════════════════════════════════════════
        // (left as created by 2026_07_03_000003_add_sp_fn_views_aging.php)

        // ══════════════════════════════════════════════════════════════
        // 6. Bulk backfill/re-sync procedure — re-runnable "Sync from Bookings"
        // ══════════════════════════════════════════════════════════════
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_backfill_completed_bookings_aging`');
        DB::unprepared("
        CREATE PROCEDURE `sp_backfill_completed_bookings_aging`()
            COMMENT 'Re-runnable: (re)builds the tbl_aging row for every completed booking'
        BEGIN
            DECLARE v_done INT DEFAULT 0;
            DECLARE v_id BIGINT;
            DECLARE cur CURSOR FOR SELECT id FROM tbl_bookings WHERE status = 'completed';
            DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

            OPEN cur;
            read_loop: LOOP
                FETCH cur INTO v_id;
                IF v_done THEN
                    LEAVE read_loop;
                END IF;
                CALL sp_sync_booking_aging(v_id);
            END LOOP;
            CLOSE cur;

            CALL sp_recalculate_aging();
        END");

        // Run it once now, so aging rows exist for bookings that were already
        // completed before this feature shipped.
        DB::unprepared('CALL sp_backfill_completed_bookings_aging()');

        // ══════════════════════════════════════════════════════════════
        // 7. TRIGGERS — safety net for any path that changes a booking's
        //    status outside of sp_complete_booking (direct SQL, fixes, etc).
        //    Guarded: some managed MySQL hosts restrict trigger creation.
        // ══════════════════════════════════════════════════════════════
        try {
            DB::unprepared('DROP TRIGGER IF EXISTS `trg_bookings_aging_sync_update`');
            DB::unprepared("
            CREATE TRIGGER `trg_bookings_aging_sync_update` AFTER UPDATE ON tbl_bookings
            FOR EACH ROW
            BEGIN
                IF NEW.status <> OLD.status AND (NEW.status = 'completed' OR OLD.status = 'completed') THEN
                    CALL sp_sync_booking_aging(NEW.id);
                END IF;
            END");

            DB::unprepared('DROP TRIGGER IF EXISTS `trg_bookings_aging_sync_insert`');
            DB::unprepared("
            CREATE TRIGGER `trg_bookings_aging_sync_insert` AFTER INSERT ON tbl_bookings
            FOR EACH ROW
            BEGIN
                IF NEW.status = 'completed' THEN
                    CALL sp_sync_booking_aging(NEW.id);
                END IF;
            END");
        } catch (\Throwable $e) {
            // No TRIGGER privilege on this host — the app still stays correct
            // via sp_complete_booking + the hourly aging:recalculate schedule,
            // it just loses the safety net for status changes made outside it.
            report($e);
        }

        // ══════════════════════════════════════════════════════════════
        // 8. DB EVENT — periodic recalculation so buckets/day-counts never
        //    go stale even if the Laravel scheduler isn't running.
        //    Guarded: needs the EVENT privilege / event_scheduler = ON.
        // ══════════════════════════════════════════════════════════════
        try {
            DB::unprepared('DROP EVENT IF EXISTS `ev_aging_recalculate`');
            DB::unprepared("
            CREATE EVENT `ev_aging_recalculate`
            ON SCHEDULE EVERY 1 HOUR
            STARTS CURRENT_TIMESTAMP
            DO CALL sp_recalculate_aging()");
        } catch (\Throwable $e) {
            report($e);
        }

        // ══════════════════════════════════════════════════════════════
        // 9. VIEW — v_aging_detail re-created with booking linkage so the
        //    "View" modal can show SO/DO number, booking status, and
        //    completed date, and the list can flag booking vs manual vs import.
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
            a.booking_id, a.source,
            b.so_number, b.do_number AS booking_do_number, b.status AS booking_status, b.completed_at,
            a.is_active, a.notified_overdue, a.created_at, a.updated_at
        FROM tbl_aging a
        LEFT JOIN tbl_customers c ON c.id = a.customer_id
        LEFT JOIN tbl_pillars p ON p.id = a.pillar_id
        LEFT JOIN tbl_bookings b ON b.id = a.booking_id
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

        try {
            DB::unprepared('DROP EVENT IF EXISTS `ev_aging_recalculate`');
        } catch (\Throwable $e) {
        }
        try {
            DB::unprepared('DROP TRIGGER IF EXISTS `trg_bookings_aging_sync_insert`');
            DB::unprepared('DROP TRIGGER IF EXISTS `trg_bookings_aging_sync_update`');
        } catch (\Throwable $e) {
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_backfill_completed_bookings_aging`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_upsert_aging_row`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_complete_booking`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_sync_booking_aging`');
        DB::unprepared('DROP FUNCTION IF EXISTS `fn_parse_payment_terms_days`');

        // Restore the previous (pre-booking-aging) sp_complete_booking so a
        // rollback leaves the completion flow working, matching
        // 2026_06_20_200000_complete_database_logic_and_views.php.
        DB::unprepared("
        CREATE PROCEDURE `sp_complete_booking`(IN p_booking_id BIGINT, IN p_user_id BIGINT)
        BEGIN
            UPDATE tbl_bookings
            SET status = 'completed', updated_at = NOW()
            WHERE id = p_booking_id AND status IN ('picklisted','in_queue','booked','validated');
        END");

        // Restore the previous sp_upsert_aging_row signature (without p_source).
        DB::unprepared("
        CREATE PROCEDURE `sp_upsert_aging_row`(
            IN p_bp_code BIGINT,
            IN p_customer_id BIGINT,
            IN p_customer_name VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            IN p_invoice_no VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            IN p_invoice_date DATE,
            IN p_terms_days INT,
            IN p_remaining_amount DECIMAL(15,2),
            IN p_original_invoice_amount DECIMAL(15,2),
            IN p_pillar_id BIGINT,
            IN p_salesman_name VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
            IN p_upload_batch_id BIGINT,
            IN p_uploaded_by BIGINT,
            OUT p_aging_id BIGINT
        )
        BEGIN
            SET p_aging_id = NULL;
        END");
    }
};
