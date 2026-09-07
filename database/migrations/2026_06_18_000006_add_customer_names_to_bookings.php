<?php
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // No duplicated customer fields are added here.
        // sold_to/sold_to_name/ship_to/ship_to_name are reflected from tbl_customers via customer_id and ship_to_customer_id.
    }

    public function down(): void
    {
        // No-op.
    }
};
