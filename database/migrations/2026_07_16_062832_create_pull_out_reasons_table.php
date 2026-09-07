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
        Schema::create('tbl_pull_out_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('pull_out_reason_code', 50);
            $table->string('description', 255);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique('pull_out_reason_code', 'tbl_pull_out_reasons_code_unique');
            $table->index('is_active', 'idx_pull_out_reasons_is_active');
        });

        Schema::table('tbl_replacements', function (Blueprint $table) {
            $table->foreign('pull_out_reason_id', 'fk_replacements_pull_out_reason')
                ->references('id')
                ->on('tbl_pull_out_reasons')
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
            $table->dropForeign('fk_replacements_pull_out_reason');
        });

        Schema::dropIfExists('tbl_pull_out_reasons');
    }
};
