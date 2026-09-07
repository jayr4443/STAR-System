<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->string('validation_status', 20)->default('pending')->after('status');
            $table->longText('validation_errors')->nullable()->after('validation_status');
            $table->date('customer_reference_date')->nullable()->after('customer_reference');
        });
    }
    public function down(): void
    {
        Schema::table('tbl_bookings', function (Blueprint $table) {
            $table->dropColumn(['validation_status', 'validation_errors', 'customer_reference_date']);
        });
    }
};
