<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $index): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }

    private function addIndexIfMissing(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table) || $this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($columns, $name) {
            $table->index($columns, $name);
        });
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if (! Schema::hasTable($table) || ! $this->indexExists($table, $index)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($index) {
            $table->dropIndex($index);
        });
    }

    public function up(): void
    {
        $this->addIndexes();
        $this->recreateFastViews();
        $this->cleanupDuplicateAgingEvents();
    }

    private function addIndexes(): void
    {
        // Booking/history screens: status filters normally order by latest records.
        $this->addIndexIfMissing('tbl_bookings', ['status', 'created_at'], 'bookings_status_created_idx');
        $this->addIndexIfMissing('tbl_bookings', ['validation_status', 'created_at'], 'bookings_validation_created_idx');
        $this->addIndexIfMissing('tbl_bookings', ['pillar_id', 'status', 'created_at'], 'bookings_pillar_status_created_idx');
        $this->addIndexIfMissing('tbl_bookings', ['customer_id', 'created_at'], 'bookings_customer_created_idx');
        $this->addIndexIfMissing('tbl_bookings', ['ship_to_customer_id', 'created_at'], 'bookings_shipto_created_idx');

        // Product maintenance and Livewire filter screens.
        $this->addIndexIfMissing('tbl_products', ['is_active', 'category'], 'products_active_category_idx');
        $this->addIndexIfMissing('tbl_products', ['is_active', 'brand'], 'products_active_brand_idx');
        $this->addIndexIfMissing('tbl_products', ['is_active', 'material_code'], 'products_active_material_code_idx');

        // Price/discount validation screens.
        $this->addIndexIfMissing('tbl_product_prices', ['is_active', 'product_id', 'pillar_id'], 'prices_active_product_pillar_idx');
        $this->addIndexIfMissing('tbl_product_prices', ['effective_from', 'effective_to'], 'prices_effective_period_idx');
        $this->addIndexIfMissing('tbl_discounts', ['is_active', 'product_id', 'pillar_id'], 'discounts_active_product_pillar_idx');
        $this->addIndexIfMissing('tbl_discounts', ['valid_from', 'valid_to'], 'discounts_valid_period_idx');

        // Customer dropdown/search screens.
        $this->addIndexIfMissing('tbl_customers', ['is_active', 'name'], 'customers_active_name_idx');
        $this->addIndexIfMissing('tbl_customers', ['is_active', 'bp_code'], 'customers_active_bp_code_idx');
        $this->addIndexIfMissing('tbl_customers', ['pillar_id', 'is_active'], 'customers_pillar_active_idx');

        // Picklist and delivery document screens.
        $this->addIndexIfMissing('tbl_picklists', ['status', 'created_at'], 'picklists_status_created_idx');
        $this->addIndexIfMissing('tbl_delivery_documents', ['booking_id', 'created_at'], 'delivery_documents_booking_created_idx');
    }

    private function recreateFastViews(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_product_list`');
        DB::unprepared('DROP VIEW IF EXISTS `v_picklist_list`');

        DB::unprepared("CREATE VIEW `v_product_list` AS
            SELECT 
                p.*,
                COUNT(pp.id) AS prices_count
            FROM tbl_products p
            LEFT JOIN tbl_product_prices pp 
                ON pp.product_id = p.id
            WHERE p.is_active = 1
            GROUP BY p.id");

        DB::unprepared("CREATE VIEW `v_picklist_list` AS
            SELECT 
                pl.id, pl.picklist_number, pl.booking_id, pl.do_number, pl.status, pl.notes,
                pl.created_by AS picklist_created_by, pl.created_at, pl.updated_at,
                b.so_number, tp.pillar_key AS pillar,
                sold.bp_code AS sold_to, sold.name AS sold_to_name,
                u.name AS creator_name,
                COUNT(pi.id) AS item_count
            FROM tbl_picklists pl
            JOIN tbl_bookings b ON b.id = pl.booking_id
            LEFT JOIN tbl_pillars tp ON tp.id = b.pillar_id
            LEFT JOIN tbl_customers sold ON sold.id = b.customer_id
            LEFT JOIN tbl_users u ON u.id = pl.created_by
            LEFT JOIN tbl_picklist_items pi ON pi.picklist_id = pl.id
            GROUP BY pl.id");
    }

    private function cleanupDuplicateAgingEvents(): void
    {
        // Keep only the app's canonical hourly aging event name.
        // These older names are safe to drop if they do not exist.
        foreach (['ev_recalculate_aging', 'ev_daily_recalculate_aging', 'ev_aging_daily_recalculate'] as $event) {
            DB::unprepared("DROP EVENT IF EXISTS `{$event}`");
        }
    }

    public function down(): void
    {
        // DB::unprepared('DROP VIEW IF EXISTS `v_booking_list_with_counts`');
        DB::unprepared('DROP VIEW IF EXISTS `v_product_list`');
        DB::unprepared('DROP VIEW IF EXISTS `v_picklist_list`');

        // Restore the previous compatible view definitions.
        // DB::unprepared("CREATE VIEW `v_booking_list_with_counts` AS
        //     SELECT v.*, fn_booking_item_count(v.id) AS items_count
        //     FROM v_booking_list v");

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

        foreach ([
            'tbl_bookings' => [
                'bookings_status_created_idx', 'bookings_validation_created_idx', 'bookings_pillar_status_created_idx',
                'bookings_customer_created_idx', 'bookings_shipto_created_idx',
            ],
            'tbl_products' => ['products_active_category_idx', 'products_active_brand_idx', 'products_active_material_code_idx'],
            'tbl_product_prices' => ['prices_active_product_pillar_idx', 'prices_effective_period_idx'],
            'tbl_discounts' => ['discounts_active_product_pillar_idx', 'discounts_valid_period_idx'],
            'tbl_customers' => ['customers_active_name_idx', 'customers_active_bp_code_idx', 'customers_pillar_active_idx'],
            'tbl_picklists' => ['picklists_status_created_idx'],
            'tbl_delivery_documents' => ['delivery_documents_booking_created_idx'],
        ] as $table => $indexes) {
            foreach ($indexes as $index) {
                $this->dropIndexIfExists($table, $index);
            }
        }
    }
};
