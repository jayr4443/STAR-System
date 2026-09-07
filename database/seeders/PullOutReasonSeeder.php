<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PullOutReasonSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            'C01' => 'For Product Sampling/Demo',
            'C02' => 'Wrong Item',
            'C03' => 'Customer Change of Mind',
            'C04' => 'Late Delivery',
            'C05' => 'Massive Pull Out',
            'C06' => 'Store Closure',
            'C07' => 'VDR Rejection',
            'C08' => 'See item reason',
            'C09' => 'Canceled Order',
            'C10' => 'Re-Invoice',
            'C11' => 'Defective Item',
            'C12' => 'Item Already Sold',
            'C13' => 'For CBK Service Item Under Warranty',
            'C14' => 'Rebook to ZGGA',
            'K01' => 'For CBK President',
            'K02' => 'For CBK Real Estate',
            'K03' => 'For CBK Accounting',
            'K04' => 'For CBK Depository',
            'K05' => 'For CBK Disbursement',
            'K06' => 'For CBK Importation',
            'K07' => 'For CBK VP-IT & Log',
            'K08' => 'For CBK Infor Tech',
            'K09' => 'For CBK Warehouse',
            'K10' => 'For CBK Service',
            'K11' => 'For CBK Data Center',
            'K12' => 'For CBK RDU',
        ];

        foreach ($reasons as $code => $description) {
            DB::table('tbl_pull_out_reasons')->updateOrInsert(
                ['pull_out_reason_code' => $code],
                [
                    'description' => $description,
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
