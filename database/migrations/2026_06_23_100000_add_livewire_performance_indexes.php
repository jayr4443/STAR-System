<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $index): bool
    {
        $database = DB::getDatabaseName();

        return DB::table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }

    private function addIndex(string $table, array $columns, string $name): void
    {
        if (!Schema::hasTable($table) || $this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($columns, $name) {
            $table->index($columns, $name);
        });
    }

    public function up(): void
    {
        // History / booking lists
        $this->addIndex('tbl_bookings', ['status', 'updated_at'], 'bookings_status_updated_idx');
        $this->addIndex('tbl_bookings', ['so_number'], 'bookings_so_number_idx');
        $this->addIndex('tbl_bookings', ['do_number'], 'bookings_do_number_idx');
        $this->addIndex('tbl_picklists', ['booking_id', 'created_at'], 'picklists_booking_created_idx');

        // Unified audit/history table, including maintenance logs
        $this->addIndex('tbl_logs', ['module', 'created_at'], 'logs_module_created_idx');
        $this->addIndex('tbl_logs', ['loggable_type', 'loggable_id', 'created_at'], 'logs_loggable_created_idx');

        // Maintenance screens
        $this->addIndex('tbl_products', ['material_code'], 'products_material_code_idx');
        $this->addIndex('tbl_products', ['category'], 'products_category_idx');
        $this->addIndex('tbl_products', ['brand'], 'products_brand_idx');
        $this->addIndex('tbl_customers', ['pillar_id', 'name'], 'customers_pillar_name_idx');
        $this->addIndex('tbl_customers', ['bp_code'], 'customers_bp_code_idx');
        $this->addIndex('tbl_product_prices', ['product_id', 'pillar_id', 'is_active'], 'prices_product_pillar_active_idx');
        $this->addIndex('tbl_product_prices', ['pillar_id', 'is_active'], 'prices_pillar_active_idx');
        $this->addIndex('tbl_discounts', ['product_id', 'pillar_id', 'is_active'], 'discounts_product_pillar_active_idx');
        $this->addIndex('tbl_discounts', ['pillar_id', 'is_active'], 'discounts_pillar_id_active_idx');
    }

    public function down(): void
    {
        foreach ([
            'tbl_bookings' => ['bookings_status_updated_idx', 'bookings_so_number_idx', 'bookings_do_number_idx'],
            'tbl_picklists' => ['picklists_booking_created_idx'],
            'tbl_logs' => ['logs_module_created_idx', 'logs_loggable_created_idx'],
            'tbl_products' => ['products_material_code_idx', 'products_category_idx', 'products_brand_idx'],
            'tbl_customers' => ['customers_pillar_name_idx', 'customers_bp_code_idx'],
            'tbl_product_prices' => ['prices_product_pillar_active_idx', 'prices_pillar_active_idx'],
            'tbl_discounts' => ['discounts_product_pillar_active_idx', 'discounts_pillar_id_active_idx'],
        ] as $table => $indexes) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) use ($indexes) {
                foreach ($indexes as $index) {
                    try { $table->dropIndex($index); } catch (\Throwable $e) {}
                }
            });
        }
    }
};
