<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_product_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('tbl_products')->restrictOnDelete();
            $table->foreignId('pillar_id')->constrained('tbl_pillars')->restrictOnDelete();
            $table->decimal('unit_price', 15, 2);
            $table->decimal('margin_limit', 5, 2)->default(0);
            $table->decimal('discount_zds1_max', 5, 2)->default(0);
            $table->decimal('discount_zds2_max', 5, 2)->default(0);
            $table->decimal('discount_zds3_max', 5, 2)->default(0);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('tbl_users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'pillar_id', 'is_active'], 'product_prices_product_pillar_active_idx');
            $table->unique(['product_id', 'pillar_id', 'effective_from'], 'product_prices_unique_period');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_product_prices'); }
};
