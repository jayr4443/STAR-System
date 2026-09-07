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
        Schema::create('tbl_charging_department', function (Blueprint $table) {
            $table->id();
            $table->string('charging_department', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique('charging_department', 'tbl_charging_department_name_unique');
            $table->index('is_active', 'idx_charging_department_is_active');
        });

        Schema::table('tbl_replacements', function (Blueprint $table) {
            $table->foreign('charging_department_id', 'fk_replacements_charging_department')
                ->references('id')
                ->on('tbl_charging_department')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_replacements', function (Blueprint $table) {
            $table->dropForeign('fk_replacements_charging_department');
        });

        Schema::dropIfExists('tbl_charging_department');
    }
};
