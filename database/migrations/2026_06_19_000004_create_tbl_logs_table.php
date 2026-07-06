<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unified audit log table for all user actions across bookings and picklists.
     *
     * This replaces the scattered tbl_logs references. All actions are
     * recorded here with a loggable_type / loggable_id (polymorphic) so the
     * same table covers bookings, picklists, and any future entities.
     */
    public function up(): void
    {
        // ── 1. Create tbl_logs ────────────────────────────────────────────
        if (!Schema::hasTable('tbl_logs')) {
            Schema::create('tbl_logs', function (Blueprint $table) {
                $table->id();

                // Polymorphic reference — links to booking, picklist, etc.
                $table->string('loggable_type', 100)->nullable()->comment('e.g. App\\Models\\Booking');
                $table->unsignedBigInteger('loggable_id')->nullable()->comment('PK of the related record');

                // Convenience FK columns for quick queries (de-normalised intentionally)
                $table->unsignedBigInteger('booking_id')->nullable();
                $table->unsignedBigInteger('picklist_id')->nullable();

                // What happened
                $table->string('action', 100)->comment('snake_case verb, e.g. create_booking, edit_booking, delete_do');
                $table->string('module', 50)->default('booking')->comment('booking | picklist | document');

                // Human-readable description and optional before/after JSON
                $table->text('description')->nullable();
                $table->text('old_values')->nullable()->comment('JSON snapshot before change');
                $table->text('new_values')->nullable()->comment('JSON snapshot after change');
                $table->text('remarks')->nullable()->comment('User-entered remarks (e.g. for deletion reason)');

                // Who, when, where
                $table->unsignedBigInteger('performed_by')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 512)->nullable();

                $table->timestamps();

                // Indexes for common query patterns
                $table->index(['loggable_type', 'loggable_id'], 'logs_loggable_idx');
                $table->index('booking_id',   'logs_booking_idx');
                $table->index('picklist_id',  'logs_picklist_idx');
                $table->index('performed_by', 'logs_user_idx');
                $table->index('action',       'logs_action_idx');
                $table->index('created_at',   'logs_created_idx');

                $table->foreign('performed_by')->references('id')->on('tbl_users')->nullOnDelete();
                $table->foreign('booking_id')->references('id')->on('tbl_bookings')->nullOnDelete();
                $table->foreign('picklist_id')->references('id')->on('tbl_picklists')->nullOnDelete();
            });
        }

        // // ── 2. Keep tbl_booking_logs for backward compat (create if missing) ──
        // if (!Schema::hasTable('tbl_booking_logs')) {
        //     Schema::create('tbl_booking_logs', function (Blueprint $table) {
        //         $table->id();
        //         $table->unsignedBigInteger('booking_id')->nullable();
        //         $table->string('action', 100);
        //         $table->text('remarks')->nullable();
        //         $table->unsignedBigInteger('performed_by')->nullable();
        //         $table->timestamps();
        //     });
        // }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_logs');
        // Schema::dropIfExists('tbl_booking_logs');
    }
};
