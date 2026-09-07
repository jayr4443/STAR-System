<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_picklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('picklist_id')->constrained('tbl_picklists')->cascadeOnDelete();
            $table->foreignId('booking_item_id')->constrained('tbl_booking_items')->cascadeOnDelete();
            $table->string('item_number', 10);
            $table->foreignId('product_id')->constrained('tbl_products')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->string('storage_location', 20)->nullable();
            $table->decimal('picked_quantity', 15, 3)->default(0);
            $table->string('status', 20)->default('pending'); // pending|picked|short
            $table->timestamps();
            $table->index(['picklist_id', 'product_id'], 'picklist_items_picklist_product_idx');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_picklist_items'); }
};
