<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notification bell backing table.
 * Uses Laravel's standard "database" notification channel shape
 * (uuid pk, morph target, type, data payload, read_at) but renamed
 * to tbl_notifications to match this project's naming convention.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');                 // Notification class FQCN
            $table->morphs('notifiable');            // notifiable_type / notifiable_id (tbl_users)
            $table->longText('data')->comment('JSON payload: title, message, url, category');                    // ['title'=>..,'message'=>..,'url'=>..,'category'=>..]
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'idx_notif_target_read');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_notifications');
    }
};
