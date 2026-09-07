<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChargingDepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'CBK General Trade - FREELANCE',
            'CBK General Trade - LUZON',
            'CBK General Trade - NCR',
            'CBK General Trade - VISMIN',
            'CBK Industrial Team 1 - UTILITIES',
            'CBK Industrial Team 2 - LINCOLN',
            'CBK Industrial Team 3 - PEZA/MFG/GOV/EDU',
            'CBK Industrial Team 4 - RETAIL/MALL/HOTE',
            'CBK Industrial Team 5 - CONSTRUCTION',
            'CBK Industrial Team 6 - VISMIN-INDUPRO',
            'For CBK Execom',
            'For CBK Facebook',
            'For CBK Fairbanks',
            'For CBK Lazada',
            'For CBK New Market Ace',
            'For CBK New Markekt N-Ace',
            'For CBK Projects',
            'For CBK SCO',
            'For CBK Service',
            'For CBK VP-Operations',
            'Personal 1 - Johnny Cobankiat',
            'Personal 2 - Jan Vincent Cobankiat',
            'Personal 3 - Jan Wesley Cobankiat',
            'Personal 5 - Shared by CBK Family',
        ];

        foreach ($departments as $department) {
            DB::table('tbl_charging_department')->updateOrInsert(
                ['charging_department' => $department],
                [
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
