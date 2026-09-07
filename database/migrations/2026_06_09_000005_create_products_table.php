<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_products', function (Blueprint $table) {
            $table->id();
            $table->string('material_code', 50)->unique();
            $table->string('material_description', 255);
            $table->string('brand', 100);
            $table->string('category', 100);
            $table->string('unit_of_measure', 10)->default('PC');
            $table->string('storage_location', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('brand');
            $table->index('category');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_products'); }
};
