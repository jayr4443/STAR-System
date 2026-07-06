<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('tbl_products')->restrictOnDelete();
            $table->foreignId('pillar_id')->constrained('tbl_pillars')->restrictOnDelete();
            $table->decimal('max_value_pct', 8, 4)->default(0);
            $table->decimal('zslp', 15, 2)->default(0);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('tbl_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'pillar_id'], 'discounts_product_pillar_idx');
            $table->index(['pillar_id', 'is_active'], 'discounts_pillar_active_idx');
        });
    }

    public function down(): void { Schema::dropIfExists('tbl_discounts'); }
};
