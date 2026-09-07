<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Administrator', 'slug' => 'admin'],
            ['name' => 'Sales Admin',   'slug' => 'sales_admin'],
            ['name' => 'Warehouse',     'slug' => 'warehouse'],
            ['name' => 'DPC',           'slug' => 'dpc'],
            ['name' => 'Finance',       'slug' => 'finance'],
            ['name' => 'Industrial',    'slug' => 'industrial'],
            ['name' => 'Fairbanks',     'slug' => 'fairbanks'],
            ['name' => 'Projects',      'slug' => 'projects'],
            ['name' => 'Service',       'slug' => 'service'],
            ['name' => 'New Market',    'slug' => 'new_market'],
            ['name' => 'Web Sales',     'slug' => 'web_sales'],
            ['name' => 'CMCU',          'slug' => 'cmcu'],
        ];
        
        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
        
        $this->command->info('✓ ' . count($roles) . ' roles seeded successfully.');
    }
}