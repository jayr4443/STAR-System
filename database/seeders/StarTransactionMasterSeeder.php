<?php
namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Pillar;
use Illuminate\Database\Seeder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Settings;

/**
 * StarTransactionMasterSeeder
 *
 * Seeds Customer, Discount, Product, and ProductPrice tables
 * from the Star_Transaction_Master.xlsx file.
 *
 * Usage: php artisan db:seed --class=StarTransactionMasterSeeder
 *
 * Place Star_Transaction_Master.xlsx in storage/app/ before running.
 */
class StarTransactionMasterSeeder extends Seeder
{
    private string $excelPath = '';

    public function run(): void
    {
        // Increase memory and execution time
        ini_set('memory_limit', '2048M');
        ini_set('max_execution_time', '0');

        // Try common locations
        foreach ([
            storage_path('app/Star_Transaction_Master.xlsx'),
            base_path('Star_Transaction_Master.xlsx'),
            '/tmp/Star_Transaction_Master.xlsx',
        ] as $path) {
            if (file_exists($path)) {
                $this->excelPath = $path;
                break;
            }
        }

        if (!$this->excelPath) {
            $this->command->warn('Star_Transaction_Master.xlsx not found. Skipping seed.');
            $this->command->line('Place the file in storage/app/ and re-run.');
            return;
        }

        // Use readDataOnly to reduce memory usage
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        
        $spreadsheet = $reader->load($this->excelPath);

        $this->seedCustomers($spreadsheet);
        $this->seedMaterials($spreadsheet);
        $this->seedListPrices($spreadsheet);
        $this->seedDiscounts($spreadsheet);
        
        // Clean up
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $reader);
        gc_collect_cycles();
    }

    private function seedCustomers($spreadsheet): void
    {
        // Use Sheet1 instead of Customer sheet
        $sheet = $spreadsheet->getSheetByName('Sheet1');
        if (!$sheet) {
            // Try first sheet if Sheet1 doesn't exist
            $sheet = $spreadsheet->getActiveSheet();
        }

        if (!$sheet) return;

        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        
        $chunkSize = 100;
        $count = 0;
        
        // Get header row (row 1 in your Excel file)
        $headerRow = 1;
        
        // Build header mapping with column letters
        $headerMap = []; // column_index => db_field
        
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $cellValue = trim(strtolower($sheet->getCell($colLetter . $headerRow)->getValue() ?? ''));
            
            if (!empty($cellValue)) {
                // Map Excel column names to your database field names
                $mapping = [
                    'acct group' => 'acct_group',
                    'company' => 'company',
                    'pillar' => 'pillar',
                    'pillar name' => 'pillar_name',
                    'bp code' => 'bp_code',
                    'title' => 'title',
                    'name' => 'name',
                    'address' => 'address',
                    'postal code' => 'postal_code',
                    'tax id' => 'tax_id',
                    'payment terms' => 'payment_terms',
                    'payment method' => 'payment_method',
                    'acct at customer' => 'acct_at_customer',
                    'region' => 'region',
                    'province' => 'province',
                    'city/municipality' => 'city_municipality',
                    'sales agent' => 'sales_agent_code',
                    'sales agent name' => 'sales_agent_name',
                    'contact person' => 'contact_person',
                    'mobile number' => 'mobile_number',
                    'tel. number' => 'tel_number',
                    'email address' => 'email_address',
                ];
                
                $headerMap[$colIndex] = $mapping[$cellValue] ?? str_replace(' ', '_', $cellValue);
            }
        }
        
        $this->command->info("Found " . count($headerMap) . " columns to import");
        
        // Process rows from row 2 onwards
        for ($row = 2; $row <= $highestRow; $row++) {
            $rowData = [];
            
            for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
                if (isset($headerMap[$colIndex])) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                    $value = $sheet->getCell($colLetter . $row)->getValue();
                    $rowData[$headerMap[$colIndex]] = $value;
                }
            }
            
            // Skip if no name
            if (empty($rowData['name'] ?? null)) {
                continue;
            }
            
            // Clean and prepare data
            $bpCode = !empty($rowData['bp_code']) ? (int)$rowData['bp_code'] : null;
            $pillar = !empty($rowData['pillar']) ? (int)$rowData['pillar'] : 20;
            $pillarModel = Pillar::where('pillar_number', (string) $pillar)->first();
            
            try {
                Customer::updateOrCreate(
                    ['bp_code' => $bpCode],
                    [
                        'acct_group'        => $rowData['acct_group'] ?? 'Sold-to Party',
                        'company'           => $rowData['company'] ?? null,
                        'pillar_id'         => $pillarModel?->id,
                        'title'             => $rowData['title'] ?? null,
                        'name'              => trim($rowData['name']),
                        'address'           => $rowData['address'] ?? null,
                        'postal_code'       => $rowData['postal_code'] ?? null,
                        'tax_id'            => $rowData['tax_id'] ?? null,
                        'payment_terms'     => $rowData['payment_terms'] ?? null,
                        'payment_method'    => $rowData['payment_method'] ?? null,
                        'acct_at_customer'  => $rowData['acct_at_customer'] ?? null,
                        'region'            => $rowData['region'] ?? null,
                        'province'          => $rowData['province'] ?? null,
                        'city_municipality' => $rowData['city_municipality'] ?? null,
                        'sales_agent_code'  => $rowData['sales_agent_code'] ?? null,
                        'sales_agent_name'  => $rowData['sales_agent_name'] ?? null,
                        'contact_person'    => $rowData['contact_person'] ?? null,
                        'mobile_number'     => $rowData['mobile_number'] ?? null,
                        'tel_number'        => $rowData['tel_number'] ?? null,
                        'email_address'     => $rowData['email_address'] ?? null,
                        'is_active'         => true,
                    ]
                );
                $count++;
                
                if ($count % 100 == 0) {
                    $this->command->info("Processed customers: {$count}");
                }
            } catch (\Exception $e) {
                $this->command->warn("Error on row {$row}: " . $e->getMessage());
            }
            
            // Free memory every 500 rows
            if ($row % 500 == 0) {
                gc_collect_cycles();
            }
        }
        
        $this->command->info("Seeded {$count} customers.");
    }

    private function seedMaterials($spreadsheet): void
    {
        $sheet = $spreadsheet->getSheetByName('Material');
        if (!$sheet) return;

        $highestRow = $sheet->getHighestRow();
        $chunkSize = 1000;
        $count = 0;
        
        for ($startRow = 3; $startRow <= $highestRow; $startRow += $chunkSize) {
            $endRow = min($startRow + $chunkSize - 1, $highestRow);
            
            for ($row = $startRow; $row <= $endRow; $row++) {
                $matCode = $sheet->getCell('A' . $row)->getValue();
                $matDesc = $sheet->getCell('B' . $row)->getValue();
                $bun = $sheet->getCell('C' . $row)->getValue();
                $brand = $sheet->getCell('D' . $row)->getValue();
                
                if (empty($matCode)) continue;
                
                Product::updateOrCreate(
                    ['material_code' => strtoupper(trim($matCode))],
                    [
                        'material_description' => trim($matDesc ?? ''),
                        'unit_of_measure'      => strtoupper(trim($bun ?? 'PC')),
                        'brand'                => trim($brand ?? ''),
                        'category'             => trim($brand ?? 'General'),
                        'is_active'            => true,
                    ]
                );
                $count++;
            }
            
            $this->command->info("Processed materials: {$count}");
            gc_collect_cycles();
        }
        
        $this->command->info("Seeded {$count} materials.");
    }

    private function seedListPrices($spreadsheet): void
    {
        // Sheet name contains date - find it
        $sheetName = null;
        foreach ($spreadsheet->getSheetNames() as $name) {
            if (str_starts_with($name, 'List Price')) {
                $sheetName = $name;
                break;
            }
        }
        
        if (!$sheetName) return;
        
        $sheet = $spreadsheet->getSheetByName($sheetName);
        $highestRow = $sheet->getHighestRow();
        $chunkSize = 500;
        $count = 0;
        
        $pillarSlugs = [10 => 'new_market_10', 20 => 'gentrade_20', 70 => 'new_market_70'];
        $pillarNames = [10 => 'New Market - Consign', 20 => 'Gen. Trade', 70 => 'New Market'];
        
        for ($startRow = 3; $startRow <= $highestRow; $startRow += $chunkSize) {
            $endRow = min($startRow + $chunkSize - 1, $highestRow);
            
            for ($row = $startRow; $row <= $endRow; $row++) {
                $pillar = $sheet->getCell('A' . $row)->getValue();
                $pillarName = $sheet->getCell('B' . $row)->getValue();
                $matCode = $sheet->getCell('C' . $row)->getValue();
                $matDesc = $sheet->getCell('D' . $row)->getValue();
                $uom = $sheet->getCell('E' . $row)->getValue();
                $amount = $sheet->getCell('F' . $row)->getValue();
                $validFrom = $sheet->getCell('G' . $row)->getValue();
                $validTo = $sheet->getCell('H' . $row)->getValue();
                
                if (empty($matCode) || empty($amount)) continue;
                
                $pillarNum = (int)$pillar;
                $pillarSlug = $pillarSlugs[$pillarNum] ?? 'all';
                $product = Product::where('material_code', strtoupper(trim($matCode)))->first();
                $pillarModel = Pillar::where('pillar_number', (string) $pillarNum)->first();
                if (!$product || !$pillarModel) continue;
                
                // Deactivate old active prices for same material+pillar
                ProductPrice::where('product_id', $product->id)
                    ->where('pillar_id', $pillarModel?->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
                
                ProductPrice::create([
                    'product_id'       => $product->id,
                    'pillar_id'        => $pillarModel->id,
                    'unit_price'       => (float)$amount,
                    'margin_limit'     => 0,
                    'discount_zds1_max'=> 0,
                    'discount_zds2_max'=> 0,
                    'discount_zds3_max'=> 0,
                    'effective_from'   => $validFrom instanceof \DateTime ? $validFrom->format('Y-m-d') : (is_string($validFrom) ? date('Y-m-d', strtotime($validFrom)) : now()->format('Y-m-d')),
                    'effective_to'     => ($validTo instanceof \DateTime && $validTo->format('Y') < 9999) ? $validTo->format('Y-m-d') : (is_string($validTo) ? date('Y-m-d', strtotime($validTo)) : null),
                    'is_active'        => true,
                ]);
                $count++;
            }
            
            $this->command->info("Processed list prices: {$count}");
            gc_collect_cycles();
        }
        
        $this->command->info("Seeded {$count} list prices.");
    }

    private function seedDiscounts($spreadsheet): void
    {
        $sheet = $spreadsheet->getSheetByName('Discount');
        if (!$sheet) return;
        
        $highestRow = $sheet->getHighestRow();
        $chunkSize = 500;
        $count = 0;
        $pillarNames = [10 => 'New Market - Consign', 20 => 'Gen. Trade', 70 => 'New Market'];
        
        for ($startRow = 3; $startRow <= $highestRow; $startRow += $chunkSize) {
            $endRow = min($startRow + $chunkSize - 1, $highestRow);
            
            for ($row = $startRow; $row <= $endRow; $row++) {
                $pillar = $sheet->getCell('A' . $row)->getValue();
                $pillarName = $sheet->getCell('B' . $row)->getValue();
                $matCode = $sheet->getCell('C' . $row)->getValue();
                $brand = $sheet->getCell('D' . $row)->getValue();
                $maxValuePct = $sheet->getCell('E' . $row)->getValue();
                $zslp = $sheet->getCell('F' . $row)->getValue();
                $validFrom = $sheet->getCell('G' . $row)->getValue();
                $validTo = $sheet->getCell('H' . $row)->getValue();
                
                if (empty($matCode)) continue;
                
                $product = Product::where('material_code', strtoupper(trim($matCode)))->first();
                $pillarModel = Pillar::where('pillar_number', (string) (int)$pillar)->first();
                if (!$product || !$pillarModel) continue;

                Discount::create([
                    'product_id'    => $product->id,
                    'pillar_id'     => $pillarModel->id,
                    'max_value_pct' => (float)($maxValuePct ?? 0),
                    'zslp'          => (float)($zslp ?? 0),
                    'valid_from'    => $validFrom instanceof \DateTime ? $validFrom->format('Y-m-d') : (is_string($validFrom) ? date('Y-m-d', strtotime($validFrom)) : now()->format('Y-m-d')),
                    'valid_to'      => ($validTo instanceof \DateTime && $validTo->format('Y') < 9999) ? $validTo->format('Y-m-d') : (is_string($validTo) ? date('Y-m-d', strtotime($validTo)) : null),
                    'is_active'     => true,
                ]);
                $count++;
            }
            
            $this->command->info("Processed discounts: {$count}");
            gc_collect_cycles();
        }
        
        $this->command->info("Seeded {$count} discounts.");
    }
}