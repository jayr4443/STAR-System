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
        Schema::create('tbl_poa', function (Blueprint $table) {
            $table->id();
            $table->string('poa_number', 50);
            $table->string('poa_type', 50);
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedBigInteger('replacement_id')->nullable();
            $table->unsignedBigInteger('pull_out_reason_id')->nullable();
            $table->string('status', 50)->default('draft');
            $table->date('scheduled_pullout_date')->nullable();
            $table->timestamp('actual_pullout_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique('poa_number', 'tbl_poa_poa_number_unique');
            $table->index(['poa_type', 'status'], 'idx_poa_type_status');
            $table->index(['booking_id', 'status'], 'idx_poa_booking_status');
            $table->index(['replacement_id', 'status'], 'idx_poa_replacement_status');
            $table->index('pull_out_reason_id', 'idx_poa_pull_out_reason_id');
            $table->index('created_by', 'idx_poa_created_by');
            $table->foreign('replacement_id', 'fk_poa_replacement')
                ->references('id')
                ->on('tbl_replacements')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('pull_out_reason_id', 'fk_poa_pull_out_reason')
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
        Schema::dropIfExists('tbl_poa');
    }
};
