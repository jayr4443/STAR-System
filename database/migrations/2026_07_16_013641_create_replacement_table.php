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
        Schema::create('tbl_replacements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->string('replacement_number', 50);
            $table->string('so_number', 50)->nullable();
            $table->string('do_number', 50)->nullable();
            $table->unsignedBigInteger('charging_department_id');
            $table->unsignedBigInteger('pull_out_reason_id');
            $table->string('status', 50)->default('draft');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('booked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique('replacement_number', 'tbl_replacements_replacement_number_unique');
            $table->index(['booking_id', 'status'], 'idx_replacements_booking_status');
            $table->index('charging_department_id', 'idx_replacements_charging_department_id');
            $table->index('pull_out_reason_id', 'idx_replacements_pull_out_reason_id');
            $table->index('so_number', 'idx_replacements_so_number');
            $table->index('do_number', 'idx_replacements_do_number');
            $table->index('created_by', 'idx_replacements_created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_replacements');
    }
};
