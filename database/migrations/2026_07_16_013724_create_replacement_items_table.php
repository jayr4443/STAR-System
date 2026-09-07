<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tbl_replacement_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('replacement_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 18, 3)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index('replacement_id', 'idx_replacement_items_replacement_id');
            $table->index('product_id', 'idx_replacement_items_product_id');
            $table->foreign('replacement_id', 'fk_tbl_replacement_items_replacement_id_tbl_replacements_id')
                ->references('id')
                ->on('tbl_replacements')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_replacement_items');
    }
};
