<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_booking_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('tbl_bookings')
                ->cascadeOnDelete();

            $table->string('item_number', 10);

            $table->foreignId('product_id')
                ->constrained('tbl_products')
                ->restrictOnDelete();

            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('discount_zds1', 5, 2)->default(0);
            $table->decimal('discount_zds2', 5, 2)->default(0);
            $table->decimal('discount_zds3', 5, 2)->default(0);
            $table->decimal('discount_zlpm', 15, 2)->default(0);
            $table->decimal('discount_zlpm_total', 15, 2)->default(0);
            $table->decimal('net_price', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);

            $table->string('storage_location', 20)->nullable();
            $table->string('source', 20)->nullable();
            $table->string('batch_number', 20)->nullable();
            $table->string('scrap_metadata', 20)->nullable();

            $table->timestamps();

            $table->unique(
                ['booking_id', 'item_number', 'product_id', 'storage_location'],
                'booking_item_unique'
            );

            $table->index(
                ['booking_id', 'product_id'],
                'booking_items_booking_product_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_booking_items');
    }
};