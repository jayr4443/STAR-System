<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->string('order_type', 10)->default('XFRO')->after('transaction_code');  // XFRO, VA01
            $table->string('division', 10)->nullable()->after('pillar_id');
            $table->string('sales_office', 20)->nullable()->after('division');
            $table->string('sales_group', 20)->nullable()->after('sales_office');
            $table->date('customer_reference_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'division', 'sales_office', 'sales_group']);
        });
    }
};
