<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add sold_to_bp_code to tbl_customers.
     *
     * For Ship-to Party rows this column stores the Sold-To BP Code they belong to
     * (the "BP CODE EQUAL OF BP CODE Starting (20) Shipto" column from the master data).
     * Null for Sold-to Party rows and Ship-to rows that have no linked Sold-To.
     */
    public function up(): void
    {
        Schema::table('tbl_customers', function (Blueprint $table) {
            $table->unsignedBigInteger('sold_to_bp_code')
                  ->nullable()
                  ->after('acct_at_customer')
                  ->comment('For Ship-to Party rows: the BP Code of the linked Sold-To party');

            $table->index(['sold_to_bp_code', 'is_active'], 'idx_customers_sold_to_bp_code');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_customers', function (Blueprint $table) {
            $table->dropIndex('idx_customers_sold_to_bp_code');
            $table->dropColumn('sold_to_bp_code');
        });
    }
};