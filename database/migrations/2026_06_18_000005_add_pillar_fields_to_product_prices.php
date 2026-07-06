<?php
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // No-op: product prices and discounts now use product_id and pillar_id foreign keys.
    }

    public function down(): void
    {
        // No-op.
    }
};
