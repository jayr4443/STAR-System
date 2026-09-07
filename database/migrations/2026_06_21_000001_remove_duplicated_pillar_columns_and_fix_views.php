<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_product_prices') || !Schema::hasTable('tbl_discounts')) {
            return;
        }

        $this->recreateMaintenanceViews();
    }

    private function recreateMaintenanceViews(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_price_list`');
        DB::unprepared('DROP VIEW IF EXISTS `vw_product_prices_with_pillar`');
        DB::unprepared('DROP VIEW IF EXISTS `v_discount_list`');

        DB::unprepared("CREATE VIEW `v_price_list` AS
            SELECT
                pp.*,
                p.material_code,
                p.unit_of_measure,
                tp.pillar_number,
                p.material_description,
                p.brand AS product_brand,
                p.category AS product_category,
                tp.pillar_name AS pillar_name,
                tp.pillar_name AS pillar_name_resolved
            FROM tbl_product_prices pp
            LEFT JOIN tbl_products p ON p.id = pp.product_id
            LEFT JOIN tbl_pillars tp ON tp.id = pp.pillar_id");

        DB::unprepared("CREATE VIEW `vw_product_prices_with_pillar` AS SELECT * FROM v_price_list");

        DB::unprepared("CREATE VIEW `v_discount_list` AS
            SELECT
                d.*,
                p.material_code,
                p.material_description,
                p.brand AS product_brand,
                tp.pillar_number,
                tp.pillar_name AS pillar_name,
                tp.pillar_name AS pillar_name_resolved,
                IF(CURDATE() >= d.valid_from AND (d.valid_to IS NULL OR CURDATE() <= d.valid_to), 1, 0) AS is_currently_valid
            FROM tbl_discounts d
            LEFT JOIN tbl_products p ON p.id = d.product_id
            LEFT JOIN tbl_pillars tp ON tp.id = d.pillar_id
            WHERE d.is_active = 1");

    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_price_list`');
        DB::unprepared('DROP VIEW IF EXISTS `vw_product_prices_with_pillar`');
        DB::unprepared('DROP VIEW IF EXISTS `v_discount_list`');
        DB::unprepared('DROP VIEW IF EXISTS `vw_discounts_with_pillar`');
    }
};
