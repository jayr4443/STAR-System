<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Completes the database-side business logic used by the Laravel/Livewire app.
 *
 * This migration intentionally runs AFTER the earlier optimization migration and
 * recreates the functions/procedures/views with signatures that match the PHP code.
 */
return new class extends Migration
{
    private function addIndexIfMissing(string $tableName, string $indexName, array $columns): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        try {
            $exists = collect(DB::select("SHOW INDEX FROM `{$tableName}`"))
                ->pluck('Key_name')
                ->contains($indexName);

            if (!$exists) {
                Schema::table($tableName, function (Blueprint $table) use ($indexName, $columns) {
                    $table->index($columns, $indexName);
                });
            }
        } catch (Throwable $e) {
            // Keep migrations resilient across MySQL/MariaDB variants.
        }
    }

    public function up(): void
    {
        $this->dropAppViews();
        $this->addPerformanceIndexes();
        $this->recreateFunctions();
        $this->recreateProcedures();
        $this->recreateViews();
    }


    private function dropAppViews(): void
    {
        // Drop dependent views first, then base views.
        foreach ([
            'vw_product_prices_with_pillar','vw_discounts_with_pillar',
            'v_booking_items_full','v_discount_list','v_picklist_list',
            'v_price_list','v_product_list','v_customer_list','v_role_permissions','v_user_list','v_booking_list'
        ] as $view) {
            DB::unprepared("DROP VIEW IF EXISTS `{$view}`");
        }
    }

    private function addPerformanceIndexes(): void
    {
        $this->addIndexIfMissing('tbl_bookings', 'idx_bookings_status_deleted_created', ['status', 'created_at']);
        $this->addIndexIfMissing('tbl_bookings', 'idx_bookings_pillar_status', ['pillar_id', 'status']);
        $this->addIndexIfMissing('tbl_bookings', 'idx_bookings_customer', ['customer_id']);
        $this->addIndexIfMissing('tbl_booking_items', 'idx_booking_items_booking_product', ['booking_id', 'product_id']);
        $this->addIndexIfMissing('tbl_picklists', 'idx_picklists_booking_status', ['booking_id', 'status']);
        $this->addIndexIfMissing('tbl_product_prices', 'idx_prices_lookup_fast', ['product_id', 'pillar_id', 'is_active', 'effective_from', 'effective_to']);
        $this->addIndexIfMissing('tbl_discounts', 'idx_discounts_lookup_fast', ['product_id', 'pillar_id', 'is_active', 'valid_from', 'valid_to']);
        $this->addIndexIfMissing('tbl_customers', 'idx_customers_lookup_fast', ['bp_code', 'pillar_id', 'is_active']);
    }

    private function recreateFunctions(): void
    {
        foreach ([
            'fn_booking_item_count', 'fn_booking_item_total', 'fn_combined_disc_pct',
            'fn_customer_pillar_name', 'fn_discount_is_valid', 'fn_net_price',
            'fn_pillar_key', 'fn_pillar_name', 'fn_price_is_effective', 'fn_user_has_permission'
        ] as $function) {
            DB::unprepared("DROP FUNCTION IF EXISTS `{$function}`");
        }

        DB::unprepared("CREATE FUNCTION `fn_net_price`(
            unit_price DECIMAL(15,2), zds1 DECIMAL(5,2), zds2 DECIMAL(5,2), zds3 DECIMAL(5,2)
        ) RETURNS DECIMAL(15,2) DETERMINISTIC
        BEGIN
            RETURN ROUND(
                COALESCE(unit_price,0)
                * (1 - LEAST(100, GREATEST(0, COALESCE(zds1,0))) / 100)
                * (1 - LEAST(100, GREATEST(0, COALESCE(zds2,0))) / 100)
                * (1 - LEAST(100, GREATEST(0, COALESCE(zds3,0))) / 100),
            2);
        END");

        DB::unprepared("CREATE FUNCTION `fn_booking_item_total`(
            p_quantity DECIMAL(15,3), p_unit_price DECIMAL(15,2),
            p_zds1 DECIMAL(5,2), p_zds2 DECIMAL(5,2), p_zds3 DECIMAL(5,2), p_zlpm DECIMAL(12,2)
        ) RETURNS DECIMAL(15,2) DETERMINISTIC
        BEGIN
            DECLARE v_net DECIMAL(15,2);
            SET v_net = fn_net_price(p_unit_price, p_zds1, p_zds2, p_zds3);
            RETURN GREATEST(0, ROUND((v_net - COALESCE(p_zlpm,0)) * COALESCE(p_quantity,0), 2));
        END");

        DB::unprepared("CREATE FUNCTION `fn_booking_item_count`(p_booking_id BIGINT)
        RETURNS INT DETERMINISTIC READS SQL DATA
        BEGIN
            DECLARE v_count INT DEFAULT 0;
            SELECT COUNT(*) INTO v_count FROM tbl_booking_items WHERE booking_id = p_booking_id;
            RETURN COALESCE(v_count, 0);
        END");

        DB::unprepared("CREATE FUNCTION `fn_combined_disc_pct`(zds1 DECIMAL(5,2), zds2 DECIMAL(5,2), zds3 DECIMAL(5,2))
        RETURNS DECIMAL(8,4) DETERMINISTIC
        BEGIN
            RETURN ROUND(100 * (1 -
                (1 - LEAST(100, GREATEST(0, COALESCE(zds1,0))) / 100) *
                (1 - LEAST(100, GREATEST(0, COALESCE(zds2,0))) / 100) *
                (1 - LEAST(100, GREATEST(0, COALESCE(zds3,0))) / 100)
            ), 4);
        END");

        DB::unprepared("CREATE FUNCTION `fn_pillar_key`(p_pillar_number INT)
        RETURNS VARCHAR(50) DETERMINISTIC
        BEGIN
            RETURN CASE p_pillar_number
                WHEN 20 THEN 'gentrade_20'
                WHEN 70 THEN 'new_market_70'
                WHEN 10 THEN 'modern_trade_10'
                ELSE 'all'
            END;
        END");

        DB::unprepared("CREATE FUNCTION `fn_pillar_name`(p_pillar_number INT)
        RETURNS VARCHAR(100) DETERMINISTIC
        BEGIN
            RETURN CASE p_pillar_number
                WHEN 20 THEN 'Gen. Trade'
                WHEN 70 THEN 'New Market'
                WHEN 10 THEN 'Modern Trade'
                ELSE 'All Pillars'
            END;
        END");

        DB::unprepared("CREATE FUNCTION `fn_customer_pillar_name`(p_pillar_number INT)
        RETURNS VARCHAR(100) DETERMINISTIC
        BEGIN
            RETURN fn_pillar_name(p_pillar_number);
        END");

        DB::unprepared("CREATE FUNCTION `fn_price_is_effective`(p_from DATE, p_to DATE, p_check DATE)
        RETURNS TINYINT(1) DETERMINISTIC
        BEGIN
            RETURN IF(COALESCE(p_check, CURDATE()) >= p_from AND (p_to IS NULL OR COALESCE(p_check, CURDATE()) <= p_to), 1, 0);
        END");

        DB::unprepared("CREATE FUNCTION `fn_discount_is_valid`(p_from DATE, p_to DATE, p_check DATE)
        RETURNS TINYINT(1) DETERMINISTIC
        BEGIN
            RETURN fn_price_is_effective(p_from, p_to, p_check);
        END");

        DB::unprepared("CREATE FUNCTION `fn_user_has_permission`(p_user_id BIGINT, p_permission_slug VARCHAR(100))
        RETURNS TINYINT(1) DETERMINISTIC READS SQL DATA
        BEGIN
            DECLARE v_count INT DEFAULT 0;
            SELECT COUNT(*) INTO v_count
            FROM tbl_users u
            JOIN tbl_role_permissions rp ON rp.role_id = u.role_id
            JOIN tbl_permissions p ON p.id = rp.permission_id
            WHERE u.id = p_user_id
              AND u.is_active = 1
              AND p.slug = p_permission_slug;
            RETURN IF(v_count > 0, 1, 0);
        END");
    }

    private function recreateProcedures(): void
    {
        foreach ([
            'sp_cancel_booking', 'sp_complete_booking', 'sp_delete_booking_do', 'sp_find_discount_for_material',
            'sp_get_booking_summary', 'sp_get_dashboard_counts', 'sp_get_user_permissions', 'sp_sync_pillar_names',
            'sp_sync_pillar_keys', 'sp_upsert_booking_item', 'sp_validate_booking_discounts'
        ] as $procedure) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$procedure}`");
        }

        DB::unprepared("CREATE PROCEDURE `sp_cancel_booking`(
            IN p_booking_id BIGINT, IN p_remarks VARCHAR(500), OUT p_result VARCHAR(500)
        )
        BEGIN
            UPDATE tbl_bookings
            SET status = 'cancelled',
                notes = CONCAT(COALESCE(notes,''), IF(COALESCE(p_remarks,'') <> '', CONCAT(' | CANCEL: ', p_remarks), '')),
                updated_at = NOW()
            WHERE id = p_booking_id AND status IN ('pending','booked','validated','in_queue','picklisted');
            SET p_result = IF(ROW_COUNT() > 0, 'Booking cancelled successfully', 'Booking not found or cannot be cancelled');
        END");

        DB::unprepared("CREATE PROCEDURE `sp_complete_booking`(IN p_booking_id BIGINT, IN p_user_id BIGINT)
        BEGIN
            UPDATE tbl_bookings
            SET status = 'completed', updated_at = NOW()
            WHERE id = p_booking_id AND status IN ('picklisted','in_queue','booked','validated');
        END");

        DB::unprepared("CREATE PROCEDURE `sp_delete_booking_do`(
            IN p_booking_id BIGINT, IN p_user_id BIGINT, IN p_remarks VARCHAR(500),
            OUT p_success TINYINT(1), OUT p_message VARCHAR(500)
        )
        BEGIN
            UPDATE tbl_bookings
            SET do_number = NULL,
                status = 'booked',
                notes = CONCAT(COALESCE(notes,''), IF(COALESCE(p_remarks,'') <> '', CONCAT(' | DELETE DO: ', p_remarks), '')),
                updated_at = NOW()
            WHERE id = p_booking_id;
            SET p_success = IF(ROW_COUNT() > 0, 1, 0);
            SET p_message = IF(p_success = 1, 'DO deleted successfully. Booking returned to booked status.', 'Booking not found or DO could not be deleted.');
        END");

        DB::unprepared("CREATE PROCEDURE `sp_find_discount_for_material`(IN p_material_code VARCHAR(50), IN p_pillar INT)
        BEGIN
            SELECT d.*
            FROM tbl_discounts d
            JOIN tbl_products p ON p.id = d.product_id
            JOIN tbl_pillars pl ON pl.id = d.pillar_id
            WHERE p.material_code = p_material_code
              AND pl.pillar_number = p_pillar
              AND d.is_active = 1
              AND CURDATE() >= d.valid_from
              AND (d.valid_to IS NULL OR CURDATE() <= d.valid_to)
            ORDER BY d.valid_from DESC, d.id DESC
            LIMIT 1;
        END");

        DB::unprepared("CREATE PROCEDURE `sp_get_booking_summary`(IN p_booking_id BIGINT)
        BEGIN
            SELECT
                b.*,
                u.name AS creator_name,
                tp.pillar_name AS pillar_name,
                c.name AS customer_name,
                COUNT(bi.id) AS item_count,
                COALESCE(SUM(bi.quantity),0) AS total_quantity,
                COALESCE(SUM(bi.total_amount),0) AS grand_total
            FROM tbl_bookings b
            LEFT JOIN tbl_users u ON u.id = b.created_by
            LEFT JOIN tbl_customers c ON c.id = b.customer_id
            LEFT JOIN tbl_pillars tp ON tp.id = b.pillar_id
            LEFT JOIN tbl_booking_items bi ON bi.booking_id = b.id
            WHERE b.id = p_booking_id
            GROUP BY b.id, u.name, tp.pillar_name, c.name;
        END");

        DB::unprepared("CREATE PROCEDURE `sp_get_dashboard_counts`()
        BEGIN
            SELECT status, COUNT(*) AS total
            FROM tbl_bookings
            GROUP BY status;
        END");

        DB::unprepared("CREATE PROCEDURE `sp_get_user_permissions`(IN p_user_id BIGINT)
        BEGIN
            SELECT p.id, p.name, p.slug, p.description
            FROM tbl_users u
            JOIN tbl_role_permissions rp ON rp.role_id = u.role_id
            JOIN tbl_permissions p ON p.id = rp.permission_id
            WHERE u.id = p_user_id AND u.is_active = 1
            ORDER BY p.name;
        END");

        DB::unprepared("CREATE PROCEDURE `sp_sync_pillar_names`()
        BEGIN
            SELECT 1 AS ok;
        END");

        DB::unprepared("CREATE PROCEDURE `sp_sync_pillar_keys`()
        BEGIN
            SELECT 1 AS ok;
        END");

        DB::unprepared("CREATE PROCEDURE `sp_upsert_booking_item`(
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
            IN p_source VARCHAR(20),
            IN  p_scrap_metadata LONGTEXT,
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
                 net_price, tax_amount, total_amount, storage_location, source, created_at, updated_at)
            VALUES
                (p_booking_id, p_item_number, p_product_id, COALESCE(p_quantity,0), COALESCE(p_unit_price,0),
                 COALESCE(p_zds1,0), COALESCE(p_zds2,0), COALESCE(p_zds3,0), COALESCE(p_zlpm,0), v_zlpm_total,
                 v_net_price, 0, v_total, p_storage_location, LEFT(COALESCE(p_source, 'manual'), 20), NOW(), NOW())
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
                 source = VALUES(source),
                 updated_at = NOW(),
                 id = LAST_INSERT_ID(id);
            SET p_item_id = LAST_INSERT_ID();
        END");

        DB::unprepared("CREATE PROCEDURE `sp_validate_booking_discounts`(IN p_booking_id BIGINT)
        BEGIN
            SELECT bi.id, p.material_code, bi.discount_zds1, bi.discount_zds2, bi.discount_zds3,
                   fn_combined_disc_pct(bi.discount_zds1, bi.discount_zds2, bi.discount_zds3) AS combined_discount_pct,
                   d.max_value_pct,
                   CASE WHEN d.id IS NULL THEN 'NO_RULE'
                        WHEN fn_combined_disc_pct(bi.discount_zds1, bi.discount_zds2, bi.discount_zds3) <= d.max_value_pct THEN 'VALID'
                        ELSE 'EXCEEDED' END AS validation_status
            FROM tbl_booking_items bi
            JOIN tbl_bookings b ON b.id = bi.booking_id
            LEFT JOIN tbl_products p ON p.id = bi.product_id
            LEFT JOIN tbl_pillars bp ON bp.id = b.pillar_id
            LEFT JOIN tbl_discounts d ON d.product_id = p.id
                AND d.pillar_id = bp.id
                AND d.is_active = 1
            WHERE bi.booking_id = p_booking_id;
        END");
    }

    private function recreateViews(): void
    {
        $this->dropAppViews();

        DB::unprepared("CREATE VIEW `v_role_permissions` AS
            SELECT r.id AS role_id, r.name AS role_name, r.slug AS role_slug,
                   p.id AS permission_id, p.name AS permission_name, p.slug AS permission_slug, p.description AS permission_description
            FROM tbl_roles r
            JOIN tbl_role_permissions rp ON rp.role_id = r.id
            JOIN tbl_permissions p ON p.id = rp.permission_id");

        DB::unprepared("CREATE VIEW `v_user_list` AS
            SELECT u.id, u.name, u.email, u.username, u.department, u.employee_id, u.role_id, u.is_active,
                   u.created_at, u.updated_at, r.name AS role_name, r.slug AS role_slug
            FROM tbl_users u
            LEFT JOIN tbl_roles r ON r.id = u.role_id");

        DB::unprepared("CREATE VIEW `v_booking_items_full` AS
            SELECT bi.*, p.material_code, p.material_description, p.brand, p.unit_of_measure,
                   fn_net_price(bi.unit_price, bi.discount_zds1, bi.discount_zds2, bi.discount_zds3) AS computed_net_price,
                   fn_booking_item_total(bi.quantity, bi.unit_price, bi.discount_zds1, bi.discount_zds2, bi.discount_zds3, bi.discount_zlpm) AS computed_total_amount,
                   fn_combined_disc_pct(bi.discount_zds1, bi.discount_zds2, bi.discount_zds3) AS combined_disc_pct
            FROM tbl_booking_items bi
            LEFT JOIN tbl_products p ON p.id = bi.product_id");

        // DB::unprepared("CREATE VIEW `v_booking_detail` AS
        //     SELECT b.*, u.name AS creator_name, c.name AS customer_name,
        //            COALESCE(tp.pillar_name, b.pillar) AS pillar_name,
        //            fn_booking_item_count(b.id) AS items_count,
        //            COALESCE((SELECT SUM(total_amount) FROM tbl_booking_items bi WHERE bi.booking_id = b.id),0) AS grand_total
        //     FROM tbl_bookings b
        //     LEFT JOIN tbl_users u ON u.id = b.created_by
        //     LEFT JOIN tbl_customers c ON c.id = b.customer_id
        //     LEFT JOIN tbl_pillars tp ON tp.id = b.pillar_id
        //     ");

        DB::unprepared("CREATE VIEW `v_booking_list` AS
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
            LEFT JOIN tbl_customers ship ON ship.id = b.ship_to_customer_id");

        // DB::unprepared("CREATE VIEW `v_booking_list_with_counts` AS
        //     SELECT v.*, fn_booking_item_count(v.id) AS items_count
        //     FROM v_booking_list v");

        DB::unprepared("CREATE VIEW `v_customer_list` AS
            SELECT c.*, tp.pillar_name AS resolved_pillar_name, tp.pillar_number
            FROM tbl_customers c
            LEFT JOIN tbl_pillars tp ON tp.id = c.pillar_id
            WHERE c.is_active = 1");

        // DB::unprepared("CREATE VIEW `v_active_prices` AS
        //     SELECT pp.*, p.material_code, p.material_description, p.brand AS product_brand, p.unit_of_measure, p.category AS product_category, tp.pillar_number, tp.pillar_name
        //     FROM tbl_product_prices pp
        //     LEFT JOIN tbl_products p ON p.id = pp.product_id
        //     LEFT JOIN tbl_pillars tp ON tp.id = pp.pillar_id
        //     WHERE pp.is_active = 1 AND fn_price_is_effective(pp.effective_from, pp.effective_to, CURDATE()) = 1");

        DB::unprepared("CREATE VIEW `v_price_list` AS
            SELECT pp.*, p.material_code, p.material_description, p.brand AS product_brand, p.unit_of_measure, p.category AS product_category,
                   tp.pillar_number, tp.pillar_name AS pillar_name_resolved
            FROM tbl_product_prices pp
            LEFT JOIN tbl_pillars tp ON tp.id = pp.pillar_id
            LEFT JOIN tbl_products p ON p.id = pp.product_id");

        DB::unprepared("CREATE VIEW `vw_product_prices_with_pillar` AS
            SELECT * FROM v_price_list");

        DB::unprepared("CREATE VIEW `v_discount_list` AS
            SELECT d.*, p.material_code, p.material_description, p.brand AS product_brand, tp.pillar_number, tp.pillar_name AS pillar_name_resolved,
                   fn_discount_is_valid(d.valid_from, d.valid_to, CURDATE()) AS is_currently_valid
            FROM tbl_discounts d
            LEFT JOIN tbl_products p ON p.id = d.product_id
            LEFT JOIN tbl_pillars tp ON tp.id = d.pillar_id
            WHERE d.is_active = 1");

        DB::unprepared("CREATE VIEW `v_product_list` AS
            SELECT p.*, (SELECT COUNT(*) FROM tbl_product_prices pp WHERE pp.product_id = p.id) AS prices_count
            FROM tbl_products p
            WHERE p.is_active = 1");

        DB::unprepared("CREATE VIEW `v_picklist_list` AS
            SELECT pl.id, pl.picklist_number, pl.booking_id, pl.do_number, pl.status, pl.notes,
                   pl.created_by AS picklist_created_by, pl.created_at, pl.updated_at,
                   b.so_number, tp.pillar_key AS pillar, sold.bp_code AS sold_to, sold.name AS sold_to_name,
                   u.name AS creator_name,
                   (SELECT COUNT(*) FROM tbl_picklist_items pi WHERE pi.picklist_id = pl.id) AS item_count
            FROM tbl_picklists pl
            JOIN tbl_bookings b ON b.id = pl.booking_id
            LEFT JOIN tbl_pillars tp ON tp.id = b.pillar_id
            LEFT JOIN tbl_customers sold ON sold.id = b.customer_id
            LEFT JOIN tbl_users u ON u.id = pl.created_by");
    }

    public function down(): void
    {
        $this->dropAppViews();
        foreach ([
            'sp_cancel_booking', 'sp_complete_booking', 'sp_delete_booking_do', 'sp_find_discount_for_material',
            'sp_get_booking_summary', 'sp_get_dashboard_counts', 'sp_get_user_permissions', 'sp_sync_pillar_names',
            'sp_sync_pillar_keys', 'sp_upsert_booking_item', 'sp_validate_booking_discounts'
        ] as $procedure) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$procedure}`");
        }
        foreach ([
            'fn_booking_item_count', 'fn_booking_item_total', 'fn_combined_disc_pct',
            'fn_customer_pillar_name', 'fn_discount_is_valid', 'fn_net_price',
            'fn_pillar_key', 'fn_pillar_name', 'fn_price_is_effective', 'fn_user_has_permission'
        ] as $function) {
            DB::unprepared("DROP FUNCTION IF EXISTS `{$function}`");
        }
    }
};
