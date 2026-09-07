<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('tbl_roles')->updateOrInsert(
            ['slug' => 'admin'],
            [
                'name'       => 'Administrator',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $roleId = DB::table('tbl_roles')
            ->where('slug', 'admin')
            ->value('id');

        DB::table('tbl_users')->updateOrInsert(
            ['username' => 'admin'],
            [
                'name'       => 'Administrator',
                'email'      => 'admin@local.test',
                'username'   => 'admin',
                'role_id'    => $roleId,
                'is_active'  => true,
                'password'   => Hash::make('123456f@'),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}