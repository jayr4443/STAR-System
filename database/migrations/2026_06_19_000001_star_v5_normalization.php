<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. tbl_booking_items: add discount_zlpm_total ──────────
        Schema::table('tbl_booking_items', function (Blueprint $table) {            if (!Schema::hasColumn('tbl_booking_items', 'discount_zlpm_total')) {
                $table->decimal('discount_zlpm_total', 15, 2)->default(0.00)
                      ->after('discount_zlpm')
                      ->comment('ZLPM × quantity = total ZLPM deduction');
            }
        });

        // ── 2. tbl_roles: add description column ──────────────────────────
        Schema::table('tbl_roles', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_roles', 'description')) {
                $table->string('description', 255)->nullable()->after('slug');
            }
        });

        // ── 3. tbl_permissions ────────────────────────────────────────────
        if (!Schema::hasTable('tbl_permissions')) {
            Schema::create('tbl_permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 100)->unique();
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });

            DB::table('tbl_permissions')->insert([
                ['name' => 'Create Bookings',    'slug' => 'create-bookings',    'description' => 'Create & manage sales documents/bookings',     'created_at' => now(), 'updated_at' => now()],
                ['name' => 'View Bookings',      'slug' => 'view-bookings',      'description' => 'View all bookings',                             'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Create Picklists',   'slug' => 'create-picklists',   'description' => 'Create picklists and delete DOs',               'created_at' => now(), 'updated_at' => now()],
                ['name' => 'View Picklists',     'slug' => 'view-picklists',     'description' => 'View picklists',                                'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Generate Documents', 'slug' => 'generate-documents', 'description' => 'Generate delivery documents',                   'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Manage Maintenance', 'slug' => 'manage-maintenance', 'description' => 'Manage products, prices, customers, discounts', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Manage Users',       'slug' => 'manage-users',       'description' => 'Create, edit, deactivate user accounts',        'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // ── 4. tbl_role_permissions ───────────────────────────────────────
        if (!Schema::hasTable('tbl_role_permissions')) {
            Schema::create('tbl_role_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('permission_id');
                $table->primary(['role_id', 'permission_id']);
                $table->foreign('role_id')->references('id')->on('tbl_roles')->cascadeOnDelete();
                $table->foreign('permission_id')->references('id')->on('tbl_permissions')->cascadeOnDelete();
            });

            // Admin (id=1) gets all permissions
            $allPermIds = DB::table('tbl_permissions')->pluck('id');
            foreach ($allPermIds as $permId) {
                DB::table('tbl_role_permissions')->insertOrIgnore(['role_id' => 1, 'permission_id' => $permId]);
            }

            // Sales Admin (id=2)
            $salesPerms = DB::table('tbl_permissions')->whereIn('slug', ['create-bookings','view-bookings','view-picklists'])->pluck('id');
            foreach ($salesPerms as $permId) {
                DB::table('tbl_role_permissions')->insertOrIgnore(['role_id' => 2, 'permission_id' => $permId]);
            }

            // Warehouse (id=3)
            $warehousePerms = DB::table('tbl_permissions')->whereIn('slug', ['view-bookings','view-picklists'])->pluck('id');
            foreach ($warehousePerms as $permId) {
                DB::table('tbl_role_permissions')->insertOrIgnore(['role_id' => 3, 'permission_id' => $permId]);
            }

            // DPC (id=4)
            $dpcPerms = DB::table('tbl_permissions')->whereIn('slug', ['view-bookings','create-picklists','view-picklists','generate-documents'])->pluck('id');
            foreach ($dpcPerms as $permId) {
                DB::table('tbl_role_permissions')->insertOrIgnore(['role_id' => 4, 'permission_id' => $permId]);
            }

            // Finance (id=5)
            $financePerms = DB::table('tbl_permissions')->whereIn('slug', ['view-bookings','view-picklists','generate-documents'])->pluck('id');
            foreach ($financePerms as $permId) {
                DB::table('tbl_role_permissions')->insertOrIgnore(['role_id' => 5, 'permission_id' => $permId]);
            }

            // Pillar roles (6–11): view-bookings only
            $viewPerm = DB::table('tbl_permissions')->where('slug','view-bookings')->value('id');
            foreach (range(6, 11) as $roleId) {
                if (DB::table('tbl_roles')->where('id', $roleId)->exists()) {
                    DB::table('tbl_role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $viewPerm]);
                }
            }
        }

        // ── 5. Backfill discount_zlpm_total for existing rows ─────────────
        DB::statement("
            UPDATE tbl_booking_items
               SET discount_zlpm_total = ROUND(discount_zlpm * quantity, 2)
             WHERE discount_zlpm > 0 AND discount_zlpm_total = 0
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_role_permissions');
        Schema::dropIfExists('tbl_permissions');

        Schema::table('tbl_booking_items', function (Blueprint $table) {
            $table->dropColumn(['discount_zlpm_total']);
        });

        Schema::table('tbl_roles', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
