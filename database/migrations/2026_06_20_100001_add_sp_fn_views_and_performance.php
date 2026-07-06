<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: ONLY Stored Procedures, Functions, and Views that are actually used in PHP code.
 * All optional/unused objects have been removed.
 */
return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        if (!Schema::hasTable($table)) {
            return false;
        }

        try {
            return collect(DB::select("SHOW INDEX FROM `{$table}`"))
                ->pluck('Key_name')
                ->contains($indexName);
        } catch (\Exception $e) {
            return false;
        }
    }

    public function up(): void
    {
        // ══════════════════════════════════════════════════════════════════
        // 1. PERFORMANCE INDEXES
        // ══════════════════════════════════════════════════════════════════

        if (Schema::hasTable('tbl_bookings')) {
            Schema::table('tbl_bookings', function (Blueprint $table) {
                if (!$this->indexExists('tbl_bookings', 'bookings_do_number_index')) {
                    $table->index('do_number');
                }
                if (!$this->indexExists('tbl_bookings', 'bookings_created_at_index')) {
                    $table->index('created_at');
                }
                if (!$this->indexExists('tbl_bookings', 'bookings_pillar_status_index')) {
                    $table->index(['pillar_id', 'status'], 'bookings_pillar_status_index');
                }
                if (!$this->indexExists('tbl_bookings', 'idx_bookings_status_created')) {
                    $table->index(['status', 'created_at'], 'idx_bookings_status_created');
                }
            });
        }

        if (Schema::hasTable('tbl_booking_items')) {
            Schema::table('tbl_booking_items', function (Blueprint $table) {
                if (!$this->indexExists('tbl_booking_items', 'booking_items_booking_id_index')) {
                    $table->index('booking_id');
                }
                if (!$this->indexExists('tbl_booking_items', 'idx_bitems_covering')) {
                    $table->index(
                        ['booking_id', 'quantity', 'unit_price', 'discount_zds1', 'discount_zds2', 'discount_zds3', 'discount_zlpm'],
                        'idx_bitems_covering'
                    );
                }
            });
        }

        if (Schema::hasTable('tbl_customers')) {
            Schema::table('tbl_customers', function (Blueprint $table) {
                if (!$this->indexExists('tbl_customers', 'idx_customers_pillar_active')) {
                    $table->index(['pillar_id', 'is_active'], 'idx_customers_pillar_active');
                }
            });
        }

        if (Schema::hasTable('tbl_discounts')) {
            Schema::table('tbl_discounts', function (Blueprint $table) {
                if (!$this->indexExists('tbl_discounts', 'idx_discounts_pillar_active')) {
                    $table->index(['pillar_id', 'is_active'], 'idx_discounts_pillar_active');
                }
                if (!$this->indexExists('tbl_discounts', 'idx_discounts_material_pillar')) {
                    $table->index(['product_id', 'pillar_id', 'is_active'], 'idx_discounts_material_pillar');
                }
            });
        }

        if (Schema::hasTable('tbl_product_prices')) {
            Schema::table('tbl_product_prices', function (Blueprint $table) {
                if (!$this->indexExists('tbl_product_prices', 'idx_prices_pillar_active')) {
                    $table->index(['pillar_id', 'is_active'], 'idx_prices_pillar_active');
                }
                if (!$this->indexExists('tbl_product_prices', 'idx_prices_matcode_active')) {
                    $table->index(['product_id', 'is_active'], 'idx_prices_matcode_active');
                }
            });
        }

        // ══════════════════════════════════════════════════════════════════
        // 2. STORED FUNCTIONS (USED IN PHP)
        // ══════════════════════════════════════════════════════════════════

        DB::unprepared('DROP FUNCTION IF EXISTS `fn_net_price`');
        DB::unprepared("
        CREATE FUNCTION `fn_net_price`(
            unit_price DECIMAL(15,2),
            zds1       DECIMAL(5,2),
            zds2       DECIMAL(5,2),
            zds3       DECIMAL(5,2)
        ) RETURNS DECIMAL(15,2)
            DETERMINISTIC
            COMMENT 'Net price after ZDS1→ZDS2→ZDS3 sequential discounts'
        BEGIN
            RETURN ROUND(
                COALESCE(unit_price,0)
                * (1 - LEAST(100, GREATEST(0, COALESCE(zds1,0))) / 100)
                * (1 - LEAST(100, GREATEST(0, COALESCE(zds2,0))) / 100)
                * (1 - LEAST(100, GREATEST(0, COALESCE(zds3,0))) / 100),
            2);
        END");

        DB::unprepared('DROP FUNCTION IF EXISTS `fn_booking_item_total`');
        DB::unprepared("
        CREATE FUNCTION `fn_booking_item_total`(
            p_quantity   DECIMAL(15,3),
            p_unit_price DECIMAL(15,2),
            p_zds1       DECIMAL(5,2),
            p_zds2       DECIMAL(5,2),
            p_zds3       DECIMAL(5,2),
            p_zlpm       DECIMAL(12,2)
        ) RETURNS DECIMAL(15,2)
            DETERMINISTIC
            COMMENT 'Full line-total: (qty × net_after_discounts) - zlpm_deduction'
        BEGIN
            DECLARE v_after_disc DECIMAL(15,4);
            SET v_after_disc = COALESCE(p_unit_price,0)
                * (1 - LEAST(100, GREATEST(0, COALESCE(p_zds1,0))) / 100)
                * (1 - LEAST(100, GREATEST(0, COALESCE(p_zds2,0))) / 100)
                * (1 - LEAST(100, GREATEST(0, COALESCE(p_zds3,0))) / 100);
            RETURN GREATEST(0, ROUND(
                (v_after_disc * COALESCE(p_quantity,0))
              - (COALESCE(p_zlpm,0) * COALESCE(p_quantity,0)),
            2));
        END");

        // ══════════════════════════════════════════════════════════════════
        // 3. STORED PROCEDURES (USED IN PHP)
        // ══════════════════════════════════════════════════════════════════

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_upsert_booking_item`');
        DB::unprepared("
        CREATE PROCEDURE `sp_upsert_booking_item`(
            IN p_booking_id BIGINT,
            IN p_item_number VARCHAR(10),
            IN p_product_id BIGINT,
            IN p_quantity DECIMAL(15,3),
            IN p_unit_price DECIMAL(15,2),
            IN p_zds1 DECIMAL(5,2),
            IN p_zds2 DECIMAL(5,2),
            IN p_zds3 DECIMAL(5,2),
            IN p_zlpm DECIMAL(12,2),
            IN p_storage_location VARCHAR(20),
            OUT p_item_id BIGINT
        )
        BEGIN
            DECLARE v_net_price DECIMAL(15,2);
            DECLARE v_zlpm_total DECIMAL(15,2);
            DECLARE v_total DECIMAL(15,2);

            SET v_net_price = fn_net_price(p_unit_price, p_zds1, p_zds2, p_zds3);
            SET v_zlpm_total = ROUND(COALESCE(p_zlpm,0) * COALESCE(p_quantity,0), 2);
            SET v_total = fn_booking_item_total(p_quantity, p_unit_price, p_zds1, p_zds2, p_zds3, p_zlpm);

            INSERT INTO tbl_booking_items
                (booking_id, item_number, product_id, quantity, unit_price,
                 discount_zds1, discount_zds2, discount_zds3, discount_zlpm, discount_zlpm_total,
                 net_price, tax_amount, total_amount, storage_location, created_at, updated_at)
            VALUES
                (p_booking_id, p_item_number, p_product_id, COALESCE(p_quantity,0), COALESCE(p_unit_price,0),
                 COALESCE(p_zds1,0), COALESCE(p_zds2,0), COALESCE(p_zds3,0), COALESCE(p_zlpm,0), v_zlpm_total,
                 v_net_price, 0, v_total, p_storage_location, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                 product_id = VALUES(product_id),
                 quantity = VALUES(quantity),
                 unit_price = VALUES(unit_price),
                 discount_zds1 = VALUES(discount_zds1),
                 discount_zds2 = VALUES(discount_zds2),
                 discount_zds3 = VALUES(discount_zds3),
                 discount_zlpm = VALUES(discount_zlpm),
                 discount_zlpm_total = VALUES(discount_zlpm_total),
                 net_price = VALUES(net_price),
                 tax_amount = VALUES(tax_amount),
                 total_amount = VALUES(total_amount),
                 storage_location = VALUES(storage_location),
                 updated_at = NOW(),
                 id = LAST_INSERT_ID(id);
            SET p_item_id = LAST_INSERT_ID();
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_cancel_booking`');
        DB::unprepared("
        CREATE PROCEDURE `sp_cancel_booking`(
            IN  p_booking_id BIGINT,
            IN  p_user_id    BIGINT,
            IN  p_remarks    VARCHAR(500),
            OUT p_success    TINYINT(1),
            OUT p_message    VARCHAR(500)
        )
            COMMENT 'Cancels a booking that is in pending or booked status'
        BEGIN
            DECLARE v_current_status VARCHAR(30);
            DECLARE EXIT HANDLER FOR SQLEXCEPTION
            BEGIN
                ROLLBACK;
                SET p_success = 0;
                SET p_message = 'Database error during cancellation';
            END;

            START TRANSACTION;
            SELECT status INTO v_current_status
            FROM tbl_bookings
            WHERE id = p_booking_id
            FOR UPDATE;

            IF v_current_status IS NULL THEN
                SET p_success = 0;
                SET p_message = 'Booking not found';
                ROLLBACK;
            ELSEIF v_current_status NOT IN ('pending','booked','validated','in_queue') THEN
                SET p_success = 0;
                SET p_message = CONCAT('Cannot cancel booking with status: ', v_current_status);
                ROLLBACK;
            ELSE
                UPDATE tbl_bookings
                SET status = 'cancelled',
                    notes = CONCAT(COALESCE(notes,''), IF(p_remarks <> '', CONCAT(' | CANCEL: ', p_remarks), '')),
                    updated_at = NOW()
                WHERE id = p_booking_id;
                COMMIT;
                SET p_success = 1;
                SET p_message = 'Booking cancelled successfully';
            END IF;
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_complete_booking`');
        DB::unprepared("
        CREATE PROCEDURE `sp_complete_booking`(
            IN  p_booking_id BIGINT,
            IN  p_user_id    BIGINT,
            OUT p_success    TINYINT(1),
            OUT p_message    VARCHAR(500)
        )
            COMMENT 'Marks a booking as completed (status = completed)'
        BEGIN
            DECLARE v_current_status VARCHAR(30);
            DECLARE EXIT HANDLER FOR SQLEXCEPTION
            BEGIN
                ROLLBACK;
                SET p_success = 0;
                SET p_message = 'Database error during completion';
            END;

            START TRANSACTION;
            SELECT status INTO v_current_status
            FROM tbl_bookings
            WHERE id = p_booking_id
            FOR UPDATE;

            IF v_current_status IS NULL THEN
                SET p_success = 0;
                SET p_message = 'Booking not found';
                ROLLBACK;
            ELSEIF v_current_status NOT IN ('picklisted','in_queue','booked') THEN
                SET p_success = 0;
                SET p_message = CONCAT('Cannot complete booking with status: ', v_current_status);
                ROLLBACK;
            ELSE
                UPDATE tbl_bookings
                SET status = 'completed', updated_at = NOW()
                WHERE id = p_booking_id;
                COMMIT;
                SET p_success = 1;
                SET p_message = 'Booking completed successfully';
            END IF;
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_get_dashboard_counts`');
        DB::unprepared("
        CREATE PROCEDURE `sp_get_dashboard_counts`()
            COMMENT 'Returns booking counts grouped by status'
        BEGIN
            SELECT status, COUNT(*) AS total
            FROM tbl_bookings
            GROUP BY status
            ORDER BY FIELD(status,'pending','validated','rejected','booked','in_queue','picklisted','completed','cancelled');
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_get_booking_summary`');
        DB::unprepared("
        CREATE PROCEDURE `sp_get_booking_summary`(IN p_booking_id BIGINT)
            COMMENT 'Returns booking header + aggregated item totals in one query'
        BEGIN
            SELECT
                b.id, b.so_number, b.do_number, pr.pillar_key AS pillar, b.status,
                sold.bp_code AS sold_to, sold.name AS sold_to_name,
                COALESCE(ship.bp_code, sold.bp_code) AS ship_to, COALESCE(ship.name, sold.name) AS ship_to_name,
                b.customer_reference, b.customer_reference_date,
                b.storage_location, b.booked_at, b.notes,
                b.created_by, b.created_at, b.updated_at,
                u.name AS creator_name,
                pr.pillar_name,
                sold.name AS customer_name,
                COUNT(bi.id) AS item_count,
                SUM(COALESCE(bi.quantity, 0)) AS total_quantity,
                SUM(COALESCE(bi.total_amount, 0)) AS grand_total
            FROM tbl_bookings b
            LEFT JOIN tbl_users u ON u.id = b.created_by
            LEFT JOIN tbl_pillars pr ON pr.id = b.pillar_id
            LEFT JOIN tbl_customers sold ON sold.id = b.customer_id
            LEFT JOIN tbl_customers ship ON ship.id = b.ship_to_customer_id
            LEFT JOIN tbl_booking_items bi ON bi.booking_id = b.id
            WHERE b.id = p_booking_id
            GROUP BY b.id, u.name, pr.pillar_name, sold.name, sold.bp_code, ship.name, ship.bp_code;
        END");

        // ══════════════════════════════════════════════════════════════════
        // 4. VIEWS (USED IN PHP)
        // ══════════════════════════════════════════════════════════════════

        DB::unprepared('DROP VIEW IF EXISTS `v_booking_list`');
        DB::unprepared("
        CREATE VIEW `v_booking_list` AS
        SELECT
            b.id, b.so_number, b.do_number, pr.pillar_key AS pillar,
            sold.bp_code AS sold_to, sold.name AS sold_to_name,
            COALESCE(ship.bp_code, sold.bp_code) AS ship_to, COALESCE(ship.name, sold.name) AS ship_to_name,
            b.status, b.validation_status, b.booked_at, b.created_at, b.updated_at, b.created_by,
            b.customer_id, b.ship_to_customer_id, b.pillar_id, b.notes,
            u.name AS creator_name,
            pr.pillar_name
        FROM tbl_bookings b
        LEFT JOIN tbl_users u ON u.id = b.created_by
        LEFT JOIN tbl_pillars pr ON pr.id = b.pillar_id
        LEFT JOIN tbl_customers sold ON sold.id = b.customer_id
        LEFT JOIN tbl_customers ship ON ship.id = b.ship_to_customer_id");

        DB::unprepared('DROP VIEW IF EXISTS `v_booking_list_with_counts`');
        DB::unprepared("
        CREATE VIEW `v_booking_list_with_counts` AS
        SELECT v.*, COUNT(bi.id) AS items_count
        FROM v_booking_list v
        LEFT JOIN tbl_booking_items bi ON bi.booking_id = v.id
        GROUP BY v.id, v.so_number, v.do_number, v.pillar, v.sold_to, v.sold_to_name, v.ship_to, v.ship_to_name,
            v.status, v.validation_status, v.booked_at, v.created_at, v.updated_at, v.created_by,
            v.customer_id, v.ship_to_customer_id, v.pillar_id, v.notes, v.creator_name, v.pillar_name");

        DB::unprepared('DROP VIEW IF EXISTS `v_customer_list`');
        DB::unprepared("
        CREATE VIEW `v_customer_list` AS
        SELECT
            c.*,
            tp.pillar_name AS resolved_pillar_name
        FROM tbl_customers c
        LEFT JOIN tbl_pillars tp ON tp.id = c.pillar_id
        WHERE c.is_active = 1");

        DB::unprepared('DROP VIEW IF EXISTS `v_product_list`');
        DB::unprepared("
        CREATE VIEW `v_product_list` AS
        SELECT
            p.id, p.material_code, p.material_description,
            p.brand, p.category, p.unit_of_measure,
            p.storage_location, p.is_active, p.notes,
            p.created_at, p.updated_at,
            COUNT(pp.id) AS prices_count
        FROM tbl_products p
        LEFT JOIN tbl_product_prices pp ON pp.product_id = p.id
        WHERE p.is_active = 1
        GROUP BY
            p.id, p.material_code, p.material_description,
            p.brand, p.category, p.unit_of_measure,
            p.storage_location, p.is_active, p.notes,
            p.created_at, p.updated_at");

        DB::unprepared('DROP VIEW IF EXISTS `v_price_list`');
        DB::unprepared("
        CREATE VIEW `v_price_list` AS
        SELECT
            pp.id,
            pp.product_id,
            pp.pillar_id,
            p.material_code,
            p.material_description,
            p.brand AS product_brand,
            p.unit_of_measure,
            p.category AS product_category,
            tp.pillar_number,
            tp.pillar_name,
            pp.unit_price,
            pp.margin_limit,
            pp.discount_zds1_max,
            pp.discount_zds2_max,
            pp.discount_zds3_max,
            DATE_FORMAT(pp.effective_from, '%Y-%m-%d') AS effective_from,
            DATE_FORMAT(pp.effective_to, '%Y-%m-%d') AS effective_to,
            pp.is_active,
            pp.created_by,
            pp.notes,
            pp.created_at,
            pp.updated_at
        FROM tbl_product_prices pp
        LEFT JOIN tbl_pillars tp ON tp.id = pp.pillar_id
        LEFT JOIN tbl_products p ON p.id = pp.product_id
        WHERE pp.is_active = 1");

        DB::unprepared('DROP VIEW IF EXISTS `v_picklist_list`');
        DB::unprepared("
        CREATE VIEW `v_picklist_list` AS
        SELECT
            pl.id,
            pl.picklist_number,
            pl.booking_id,
            pl.do_number,
            pl.status,
            pl.notes,
            pl.created_by AS picklist_created_by,
            pl.created_at,
            pl.updated_at,
            b.so_number,
            pr.pillar_key AS pillar,
            sold.bp_code AS sold_to,
            sold.name AS sold_to_name,
            u.name AS creator_name,
            (SELECT COUNT(*) FROM tbl_picklist_items WHERE picklist_id = pl.id) AS item_count
        FROM tbl_picklists pl
        JOIN tbl_bookings b ON b.id = pl.booking_id
        LEFT JOIN tbl_pillars pr ON pr.id = b.pillar_id
        LEFT JOIN tbl_customers sold ON sold.id = b.customer_id
        LEFT JOIN tbl_users u ON u.id = pl.created_by");

        DB::unprepared('DROP VIEW IF EXISTS `vw_discounts_with_pillar`');
        DB::unprepared("
        CREATE VIEW `vw_discounts_with_pillar` AS
        SELECT
            d.id,
            d.product_id,
            d.pillar_id,
            p.material_code,
            p.material_description,
            p.brand AS product_brand,
            tp.pillar_number,
            tp.pillar_name,
            d.max_value_pct,
            d.zslp,
            DATE_FORMAT(d.valid_from, '%Y-%m-%d') AS valid_from,
            DATE_FORMAT(d.valid_to, '%Y-%m-%d') AS valid_to,
            d.is_active,
            d.notes,
            d.created_by,
            d.created_at,
            d.updated_at
        FROM tbl_discounts d
        LEFT JOIN tbl_products p ON p.id = d.product_id
        LEFT JOIN tbl_pillars tp ON tp.id = d.pillar_id");

        DB::unprepared('DROP VIEW IF EXISTS `vw_product_prices_with_pillar`');
        DB::unprepared("
        CREATE VIEW `vw_product_prices_with_pillar` AS
        SELECT * FROM v_price_list");
    }

    public function down(): void
    {
        // Drop views
        DB::statement('DROP VIEW IF EXISTS vw_product_prices_with_pillar');
        DB::statement('DROP VIEW IF EXISTS vw_discounts_with_pillar');
        DB::statement('DROP VIEW IF EXISTS v_picklist_list');
        DB::statement('DROP VIEW IF EXISTS v_price_list');
        DB::statement('DROP VIEW IF EXISTS v_product_list');
        DB::statement('DROP VIEW IF EXISTS v_customer_list');
        // DB::statement('DROP VIEW IF EXISTS v_active_customers');
        DB::statement('DROP VIEW IF EXISTS v_booking_list_with_counts');
        DB::statement('DROP VIEW IF EXISTS v_booking_list');

        // Drop procedures
        DB::statement('DROP PROCEDURE IF EXISTS sp_get_booking_summary');
        DB::statement('DROP PROCEDURE IF EXISTS sp_get_dashboard_counts');
        DB::statement('DROP PROCEDURE IF EXISTS sp_complete_booking');
        DB::statement('DROP PROCEDURE IF EXISTS sp_cancel_booking');
        DB::statement('DROP PROCEDURE IF EXISTS sp_upsert_booking_item');

        // Drop functions
        DB::statement('DROP FUNCTION IF EXISTS fn_booking_item_total');
        DB::statement('DROP FUNCTION IF EXISTS fn_net_price');

        // Drop indexes
        try {
            if (Schema::hasTable('tbl_bookings')) {
                Schema::table('tbl_bookings', function (Blueprint $table) {
                    $table->dropIndexIfExists('bookings_do_number_index');
                    $table->dropIndexIfExists('bookings_created_at_index');
                    $table->dropIndexIfExists('bookings_pillar_status_index');
                    $table->dropIndexIfExists('bookings_sold_to_index');
                    $table->dropIndexIfExists('idx_bookings_status_created');
                });
            }
            if (Schema::hasTable('tbl_booking_items')) {
                Schema::table('tbl_booking_items', function (Blueprint $table) {
                    $table->dropIndexIfExists('booking_items_booking_id_index');
                    $table->dropIndexIfExists('idx_bitems_covering');
                });
            }
            if (Schema::hasTable('tbl_customers')) {
                Schema::table('tbl_customers', function (Blueprint $table) {
                    $table->dropIndexIfExists('idx_customers_pillar_active');
                });
            }
            if (Schema::hasTable('tbl_discounts')) {
                Schema::table('tbl_discounts', function (Blueprint $table) {
                    $table->dropIndexIfExists('idx_discounts_pillar_active');
                    $table->dropIndexIfExists('idx_discounts_material_pillar');
                });
            }
            if (Schema::hasTable('tbl_product_prices')) {
                Schema::table('tbl_product_prices', function (Blueprint $table) {
                    $table->dropIndexIfExists('idx_prices_pillar_active');
                    $table->dropIndexIfExists('idx_prices_matcode_active');
                });
            }
        } catch (\Throwable $e) {
            // Silently ignore
        }
    }
};