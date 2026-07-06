<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_users', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('role_id');
            }
            if (!Schema::hasColumn('tbl_users', 'guid')) {
                $table->string('guid')->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('tbl_users', 'domain')) {
                $table->string('domain')->nullable()->after('guid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'guid', 'domain']);
        });
    }
};