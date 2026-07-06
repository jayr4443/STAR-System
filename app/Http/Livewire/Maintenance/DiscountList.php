<?php

namespace App\Http\Livewire\Maintenance;

use App\Models\Discount;
use App\Models\Pillar;
use App\Models\Product;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;  

class DiscountList extends Component
{
    use WithPagination, WithFileUploads;

    // Sorting and pagination properties
    public string $search = '';
    public string $filterPillar = '';
    public int $perPage = 10;
    public string $sortField = 'pillar';
    public string $sortDirection = 'asc';
    
    public bool $showForm = false;
    public bool $confirmDelete = false;
    public ?int $deleteId = null;

    // Upload
    public $uploadFile = null;
    public bool $showUpload = false;
    public string $uploadResult = '';
    public bool $uploadSuccess = false;

    // Upload result modal
    public bool $showUploadResult = false;
    public bool $uploadResultIsError = false;
    public string $uploadResultTitle = '';
    public string $uploadResultMessage = '';
    public array $uploadResultErrors = [];

    // Form fields
    public ?int $editId = null;
    public string $pillar = '20';
    public string $pillar_name = '';
    public string $material_code = '';
    public string $material_search = '';
    public array $materialSuggestions = [];
    public bool $showMatSuggest = false;
    public string $brand = '';
    public string $max_value_pct = '0';
    public string $zslp = '0';
    public string $valid_from = '';
    public string $valid_to = '';
    public bool $is_active = true;
    public string $notes = '';

    // Confirm modal
    public bool $showSaveConfirm = false;
    public bool $showDeleteConfirm = false;
    public string $confirmTitle = '';
    public string $confirmMessage = '';
    public array $pillarOptions = [];

    // Define sortable fields
    protected array $sortableFields = [
        'pillar', 'material_code', 'brand', 
        'max_value_pct', 'zslp', 'valid_from', 'valid_to', 'is_active'
    ];

    protected function rules(): array
    {
        $pillarOptions = Pillar::dropdown();
        return [
            'pillar' => 'required' . ($pillarOptions ? '|in:' . implode(',', array_keys($pillarOptions)) : ''),
            'material_code' => 'required|string|max:50|exists:tbl_products,material_code',
            'brand' => 'nullable|string|max:100',
            'max_value_pct' => 'required|numeric|gt:0|max:100',
            'zslp' => 'required|numeric|gt:0',
            'valid_from' => 'required|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
            'is_active' => 'boolean',
        ];
    }

    protected function messages(): array
    {
        return [
            'max_value_pct.required' => 'The max value % field is required.',
            'max_value_pct.gt' => 'The max value % must be greater than 0.',
            'zslp.required' => 'The ZSLP field is required.',
            'zslp.gt' => 'The ZSLP must be greater than 0.',
            'valid_from.required' => 'The valid from field is required.',
        ];
    }

    // Reset pagination when filters change
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterPillar(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    // Material search with auto-suggestion
    public function updatedMaterialSearch(): void
    {
        if (strlen($this->material_search) >= 2) {
            $this->materialSuggestions = Product::where('material_code', 'like', "%{$this->material_search}%")
                ->orWhere('material_description', 'like', "%{$this->material_search}%")
                ->limit(10)
                ->get(['material_code', 'material_description', 'brand'])
                ->toArray();
            $this->showMatSuggest = true;
        } else {
            $this->materialSuggestions = [];
            $this->showMatSuggest = false;
        }
    }

    public function selectMaterial($code, $brand = null): void
    {
        $this->material_code = $code;
        $this->material_search = $code;
        $this->brand = $brand ?? '';
        $this->showMatSuggest = false;
        
        // Optionally fetch additional product info
        $product = Product::where('material_code', $code)->first();
        if ($product && empty($this->brand)) {
            $this->brand = $product->brand;
        }
    }

    // Sorting method
    public function sortBy(string $field): void
    {
        if (!in_array($field, $this->sortableFields)) {
            return;
        }
        
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        
        $this->resetPage();
    }

    /**
     * Find a discount for a material using stored procedure
     */
    private function findDiscountWithSP(string $materialCode, int $pillar): ?object
    {
        try {
            $result = DB::selectOne('CALL sp_find_discount_for_material(?, ?)', [
                $materialCode,
                $pillar
            ]);
            return $result;
        } catch (\Exception $e) {
            // Fallback to Eloquent
            return Discount::findForMaterial($materialCode, $pillar);
        }
    }

    /**
     * Check if discount is valid using stored function
     */
    private function isDiscountValid($discount): bool
    {
        // Avoid one database function call per visible row. This mirrors
        // fn_discount_is_valid() directly in PHP for faster pagination/filtering.
        if (empty($discount->is_active)) {
            return false;
        }

        $today = date('Y-m-d');
        if (!empty($discount->valid_from) && substr((string) $discount->valid_from, 0, 10) > $today) {
            return false;
        }
        if (!empty($discount->valid_to) && substr((string) $discount->valid_to, 0, 10) < $today) {
            return false;
        }

        return true;
    }

    public function openCreate(): void
    {
        $this->pillarOptions = Pillar::dropdown();
        $this->pillar = (string)(array_key_first($this->pillarOptions) ?? '20');
        $this->pillar_name = $this->pillarOptions[$this->pillar] ?? ($this->pillarOptions[(int)$this->pillar] ?? '');
        $this->reset(['editId','material_code','material_search','brand','notes']);
        $this->materialSuggestions = [];
        $this->showMatSuggest = false;
        $this->max_value_pct = '0';
        $this->zslp = '0';
        $this->valid_from = now()->format('Y-m-d');
        $this->valid_to = '';
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->pillarOptions = Pillar::dropdown();
        $d = Discount::findOrFail($id);
        $this->editId = $d->id;
        $this->pillar = (string)$d->pillar;
        $this->pillar_name = $this->getPillarNameFromNumber((int) $d->pillar);
        $this->material_code = $d->material_code;
        $this->material_search = $d->material_code;
        $this->brand = $d->brand ?? '';
        $this->max_value_pct = (string)round((float)$d->max_value_pct * 100, 4);
        $this->zslp = (string)$d->zslp;
        $this->valid_from = $d->valid_from?->format('Y-m-d') ?? '';
        $this->valid_to = $d->valid_to?->format('Y-m-d') ?? '';
        $this->is_active = $d->is_active;
        $this->notes = $d->notes ?? '';
        
        // Ensure pillar_name is set if empty
        if (empty($this->pillar_name)) {
            if (isset($this->pillarOptions[$this->pillar])) {
                $this->pillar_name = $this->pillarOptions[$this->pillar];
            } else {
                $this->pillar_name = $this->getPillarNameFromNumber((int)$this->pillar);
            }
        }
        $this->showForm = true;
    }

    public function updatedPillar(): void
    {
        $this->pillarOptions = Pillar::dropdown();
        $key = is_numeric($this->pillar) ? (int) $this->pillar : $this->pillar;
        
        // First try from Pillar dropdown
        if (isset($this->pillarOptions[$key])) {
            $this->pillar_name = $this->pillarOptions[$key];
        } else {
            // Fallback to hardcoded names
            $this->pillar_name = $this->getPillarNameFromNumber((int)$this->pillar);
        }
    }

    private function getPillarNameFromNumber(int $number): string
    {
        return match ($number) {
            10 => 'New Market - Consign',
            20 => 'Gen. Trade',
            30 => 'Industrial',
            70 => 'New Market',
            80 => 'Web Sales',
            default => 'Unknown Pillar'
        };
    }

    public function promptSave(): void
    {
        $this->validate();
        $this->confirmTitle = $this->editId ? 'Update Discount Record?' : 'Create Discount Record?';
        $pillarDisplay = $this->pillar_name ? $this->pillar . ' – ' . $this->pillar_name : $this->pillar;
        $this->confirmMessage = 'Pillar <strong>' . $pillarDisplay . '</strong> · Material <strong>' . strtoupper($this->material_code) . '</strong> · Max <strong>' . $this->max_value_pct . '%</strong> · ZSLP <strong>' . $this->zslp . '</strong>';
        $this->showSaveConfirm = true;
    }

    public function save(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $this->showSaveConfirm = false;

        $this->pillarOptions = $this->pillarOptions ?: Pillar::dropdown();
        $key = is_numeric($this->pillar) ? (int) $this->pillar : $this->pillar;
        
        // Force pillar_name to be set from Pillar dropdown
        if (empty($this->pillar_name) && isset($this->pillarOptions[$key])) {
            $this->pillar_name = $this->pillarOptions[$key];
        }
        
        // Also try to get from Pillar model if still empty
        if (empty($this->pillar_name)) {
            $pillarModel = Pillar::where('pillar_number', $this->pillar)->first();
            if ($pillarModel) {
                $this->pillar_name = $pillarModel->pillar_name;
            }
        }

        // Verify material exists
        $product = Product::where('material_code', strtoupper($this->material_code))->first();
        if (!$product) {
            session()->flash('error', 'Material code not found in Product List. Please add it first.');
            return;
        }

        $data = [
            'pillar_id' => Pillar::where('pillar_number', (string)$this->pillar)->value('id'),
            'product_id' => $product->id,
            'max_value_pct' => round((float) $this->max_value_pct / 100, 6),
            'zslp' => (float) $this->zslp,
            'valid_from' => $this->valid_from,
            'valid_to' => $this->valid_to ?: null,
            'is_active' => $this->is_active,
            'notes' => $this->notes ?: null,
            'created_by' => Auth::id(),
        ];

        if ($this->editId) {
            $discount = Discount::findOrFail($this->editId);
            $oldValues = $discount->getOriginal();
            $discount->update($data);
            \App\Services\AuditLog::maintenance(Discount::class, $discount->id, 'update_discount', 'Discount updated: ' . $discount->material_code, $oldValues, $discount->fresh()->toArray());
            session()->flash('success', 'Discount updated successfully.');
        } else {
            $discount = Discount::create($data);
            \App\Services\AuditLog::maintenance(Discount::class, $discount->id, 'create_discount', 'Discount created: ' . $discount->material_code, [], $discount->toArray());
            session()->flash('success', 'Discount added successfully.');
        }

        $this->showForm = false;
        $this->resetPage();
    }

    public function cancelSave(): void
    {
        $this->showSaveConfirm = false;
    }

    // public function confirmDelete(int $id): void
    // {
    //     $this->promptDelete($id);
    // }

    // public function promptDelete(int $id): void
    // {
    //     $d = Discount::findOrFail($id);
    //     $this->deleteId = $id;
    //     $this->confirmTitle = 'Delete Discount Record?';
    //     $this->confirmMessage = 'Material <strong>' . $d->material_code . '</strong> · Pillar <strong>' . $d->pillar . '</strong> will be permanently deleted.';
    //     $this->showDeleteConfirm = true;
    // }

    // public function deleteDiscount(): void
    // {
    //     $discount = Discount::findOrFail($this->deleteId);
    //     $materialCode = $discount->material_code;
    //     $oldValues = $discount->toArray();
    //     $discount->update(['is_active' => false]);
    //     \App\Services\AuditLog::maintenance(Discount::class, $this->deleteId, 'deactivate_discount', "Discount deactivated: {$materialCode}", $oldValues);
    //     $this->showDeleteConfirm = false;
    //     $this->deleteId = null;
    //     session()->flash('success', 'Discount deleted successfully.');
    //     $this->resetPage();
    // }

    // public function cancelDelete(): void
    // {
    //     $this->showDeleteConfirm = false;
    // }

    // ── Upload Excel ──────────────────────────────────────────────────
    public function uploadDiscounts(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        // Increase time limit to handle large files
        set_time_limit(1200); // 20 minutes max
        
        // Increase memory limit
        ini_set('memory_limit', '1024M');
        $this->validate([
            'uploadFile' => 'required|file|mimes:xlsx,xls,csv|max:20480'
        ]);

        try {
            $path = $this->uploadFile->getRealPath();
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            // Remove header row
            $headerRow = array_shift($rows);
            
            // Map column headers to indices
            $columnMap = [];
            foreach ($headerRow as $index => $header) {
                $headerLower = strtolower(trim($header));
                if (str_contains($headerLower, 'pillar') && !str_contains($headerLower, 'name')) {
                    $columnMap['pillar'] = $index;
                } elseif (str_contains($headerLower, 'pillar name')) {
                    $columnMap['pillar_name'] = $index;
                } elseif (str_contains($headerLower, 'material code')) {
                    $columnMap['material_code'] = $index;
                } elseif (str_contains($headerLower, 'brand')) {
                    $columnMap['brand'] = $index;
                } elseif (str_contains($headerLower, 'max value %') || str_contains($headerLower, 'max value')) {
                    $columnMap['max_value_pct'] = $index;
                } elseif (str_contains($headerLower, 'zslp')) {
                    $columnMap['zslp'] = $index;
                } elseif (str_contains($headerLower, 'valid from') || str_contains($headerLower, 'effective from')) {
                    $columnMap['valid_from'] = $index;
                } elseif (str_contains($headerLower, 'valid to') || str_contains($headerLower, 'effective to')) {
                    $columnMap['valid_to'] = $index;
                }
            }

            $created = 0;
            $updated = 0;
            $skipped = 0;
            $errors = [];
            $newMaterials = [];
            $instructionRowCount = 0;
            
            $pillarNames = [
                10 => 'New Market - Consign',
                20 => 'Gen. Trade', 
                30 => 'Industrial',
                70 => 'New Market',
                80 => 'Web Sales'
            ];

            DB::transaction(function () use ($rows, $columnMap, $pillarNames, &$created, &$updated, &$skipped, &$errors, &$newMaterials, &$instructionRowCount) {
                
                // First, find where the actual data starts
                $dataStartIndex = null;
                foreach ($rows as $index => $row) {
                    $pillarValue = isset($columnMap['pillar']) ? trim($row[$columnMap['pillar']] ?? '') : '';
                    $materialCode = isset($columnMap['material_code']) ? trim($row[$columnMap['material_code']] ?? '') : '';
                    
                    // If we find a row with numeric pillar and non-empty material, this is data
                    if (is_numeric($pillarValue) && !empty($materialCode)) {
                        $dataStartIndex = $index;
                        break;
                    }
                }
                
                // If no data found, return early
                if ($dataStartIndex === null) {
                    return;
                }
                
                // Count instruction rows (rows before data starts)
                $instructionRowCount = $dataStartIndex;
                
                // Many SAP/Excel exports only fill the "Pillar" cell on the first row
                // of each pillar block (merged-cell style) and leave it blank on every
                // following row in that block. Without this, every blank-pillar row
                // gets silently skipped — which is almost certainly why most rows in a
                // multi-pillar export were dropped. Carry the last seen pillar forward.
                $lastPillar     = null;
                $lastPillarName = '';

                // Now process only the actual data rows
                for ($i = $dataStartIndex; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $rowNumber = $i + 2; // +2 because of header and 0-indexing
                    
                    $pillarValueRaw = isset($columnMap['pillar']) ? trim($row[$columnMap['pillar']] ?? '') : '';
                    $materialCode   = isset($columnMap['material_code']) ? trim($row[$columnMap['material_code']] ?? '') : '';
                    
                    // Skip completely empty rows
                    if (empty(array_filter($row))) {
                        $skipped++;
                        continue;
                    }

                    if (is_numeric($pillarValueRaw)) {
                        // Real pillar value on this row — remember it for any blank
                        // rows that follow underneath it.
                        $lastPillar     = (int)$pillarValueRaw;
                        $lastPillarName = isset($columnMap['pillar_name']) ? trim($row[$columnMap['pillar_name']] ?? '') : '';
                        $pillarValue    = $pillarValueRaw;
                    } elseif ($lastPillar !== null && !empty($materialCode)) {
                        // Blank pillar cell on a data row — assume it belongs to the
                        // same pillar block as the row(s) above it.
                        $pillarValue = (string)$lastPillar;
                    } else {
                        $pillarValue = $pillarValueRaw;
                    }

                    // Skip rows without required data — now with a reason logged
                    // instead of a silent count, so the next failed upload tells you
                    // exactly what's wrong instead of just "X rows skipped".
                    if (empty($materialCode) || !is_numeric($pillarValue)) {
                        $skipped++;
                        if (empty($materialCode) && !is_numeric($pillarValue)) {
                            $reason = "Material Code is empty and no Pillar value could be resolved";
                        } elseif (empty($materialCode)) {
                            $reason = "Material Code is empty";
                        } else {
                            $reason = "Pillar value '{$pillarValueRaw}' is not numeric and no prior pillar to fall back on";
                        }
                        $errors[] = "Row {$rowNumber}: {$reason}";
                        \Log::warning("Discount upload row {$rowNumber} skipped: {$reason}");
                        continue;
                    }

                    // Get values from mapped columns
                    $pillar = (int)$pillarValue;
                    $pillarName = isset($columnMap['pillar_name']) ? trim($row[$columnMap['pillar_name']] ?? '') : '';
                    if (empty($pillarName)) {
                        $pillarName = $lastPillarName;
                    }
                    $matCode = strtoupper($materialCode);
                    $brand = isset($columnMap['brand']) ? trim($row[$columnMap['brand']] ?? '') : '';
                    
                    // Parse Max Value %
                    $maxPctRaw = isset($columnMap['max_value_pct']) ? trim($row[$columnMap['max_value_pct']] ?? '0') : '0';
                    $maxPct = $this->parsePercentageValue($maxPctRaw);
                    
                    // Parse ZSLP
                    $zslpRaw = isset($columnMap['zslp']) ? trim($row[$columnMap['zslp']] ?? '0') : '0';
                    $zslp = $this->parseCurrencyValue($zslpRaw);

                    $vFrom = isset($columnMap['valid_from']) ? ($row[$columnMap['valid_from']] ?? null) : null;
                    $vTo = isset($columnMap['valid_to']) ? ($row[$columnMap['valid_to']] ?? null) : null;

                    // Validate required fields - only count as error if it's a data row
                    if ($maxPct <= 0 || $zslp <= 0) {
                        $skipped++;
                        if ($maxPct <= 0) {
                            $msg = "Row {$rowNumber} ({$matCode}): Max Value % must be greater than 0 (got '{$maxPctRaw}')";
                            $errors[] = $msg;
                            \Log::warning($msg);
                        }
                        if ($zslp <= 0) {
                            $msg = "Row {$rowNumber} ({$matCode}): ZSLP must be greater than 0 (got '{$zslpRaw}')";
                            $errors[] = $msg;
                            \Log::warning($msg);
                        }
                        continue;
                    }

                    // Verify material exists - if not, create it automatically
                    $product = Product::where('material_code', $matCode)->first();
                    if (!$product) {
                        $product = Product::create([
                            'material_code' => $matCode,
                            'material_description' => 'Auto-created from discount upload',
                            'brand' => $brand ?: 'Unknown',
                            'category' => 'Uncategorized',
                            'unit_of_measure' => 'PC',
                            'storage_location' => null,
                            'is_active' => true,
                            'created_by' => Auth::id(),
                        ]);
                        $newMaterials[] = $matCode;
                    }

                    // Parse Valid From date
                    $validFrom = $this->parseDateValue($vFrom);
                    if (!$validFrom) {
                        $validFrom = now()->format('Y-m-d');
                    }

                    // Parse Valid To date
                    $validTo = $this->parseDateValue($vTo);
                    if (!$validTo || $validTo === '9999-12-31') {
                        $validTo = null;
                    }

                    // Check if discount already exists
                    $pillarModel = Pillar::where('pillar_number', (string)$pillar)->first();
                    $existingDiscount = Discount::where('product_id', $product->id)
                        ->where('pillar_id', $pillarModel?->id)
                        ->where('valid_from', $validFrom)
                        ->first();

                    // If maxPct is already in decimal form (<= 1), keep as is, otherwise divide by 100
                    $maxValuePct = ($maxPct <= 1) ? round($maxPct, 6) : round($maxPct / 100, 6);

                    $discountData = [
                        'pillar_id' => $pillarModel?->id,
                        'product_id' => $product->id,
                        'max_value_pct' => $maxValuePct,
                        'zslp' => $zslp,
                        'valid_from' => $validFrom,
                        'valid_to' => $validTo,
                        'is_active' => true,
                        'created_by' => Auth::id(),
                    ];

                    if ($existingDiscount) {
                        $existingDiscount->update($discountData);
                        $updated++;
                    } else {
                        Discount::create($discountData);
                        $created++;
                    }
                }
            });

            $this->uploadFile = null;
            $this->showUpload = false;

            // Build success/error message
            $message = "Import complete: {$created} created, {$updated} updated";
            
            if ($skipped > 0) {
                $message .= ", {$skipped} rows skipped";
            }
            
            if ($instructionRowCount > 0) {
                $message .= " ({$instructionRowCount} instruction rows ignored)";
            }
            
            if (!empty($newMaterials)) {
                $message .= ". " . count($newMaterials) . " new material(s) auto-added to Product List.";
            }
            
            // Handle errors - limit to show only the first few
            if (!empty($errors)) {
                $errorCount = count($errors);
                $displayErrors = array_slice($errors, 0, 5);
                $errorMessage = implode('; ', $displayErrors);
                
                if ($errorCount > 5) {
                    $errorMessage .= " and " . ($errorCount - 5) . " more errors...";
                }
                
                $message .= " Errors: " . $errorMessage;
                session()->flash('error', $message);
            } else {
                session()->flash('success', $message);
            }
            
        } catch (\Exception $e) {
            session()->flash('error', 'Import failed: ' . $e->getMessage());
        }
        
        $this->resetPage();
    }

    // Helper method to parse date values (handles m/d/Y, Y-m-d, Excel dates)
    private function parseDateValue($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // If it's already a DateTime object
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        // If it's an Excel numeric date
        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }

        // Convert to string and trim
        $dateString = trim((string)$value);
        
        // Try m/d/Y format first (e.g., 06/18/2025)
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $dateString)) {
            try {
                $date = \Carbon\Carbon::createFromFormat('m/d/Y', $dateString);
                if ($date) {
                    return $date->format('Y-m-d');
                }
            } catch (\Exception $e) {
                // Continue to next format
            }
        }
        
        // Try m/d/Y H:i:s format (e.g., 06/18/2025 00:00:00)
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4} \d{2}:\d{2}:\d{2}$/', $dateString)) {
            try {
                $date = \Carbon\Carbon::createFromFormat('m/d/Y H:i:s', $dateString);
                if ($date) {
                    return $date->format('Y-m-d');
                }
            } catch (\Exception $e) {
                // Continue to next format
            }
        }
        
        // Try Y-m-d format
        try {
            $date = new \DateTime($dateString);
            return $date->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    // Parse percentage values
    private function parsePercentageValue($value): float
    {
        if (empty($value)) {
            return 0;
        }
        
        if (is_string($value)) {
            $value = trim(str_replace('%', '', $value));
        }
        
        $floatValue = (float) $value;
        
        if ($floatValue <= 1 && $floatValue > 0) {
            return $floatValue;
        }
        
        return $floatValue;
    }

    // Parse currency values (handles commas)
    private function parseCurrencyValue($value): float
    {
        if (empty($value)) {
            return 0;
        }
        
        if (is_numeric($value)) {
            return (float) $value;
        }
        
        // Remove commas, currency symbols, and spaces
        $cleaned = preg_replace('/[^0-9.-]/', '', (string) $value);
        
        return (float) $cleaned;
    }

    // ── Download template ─────────────────────────────────────────────
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Discount Template');

        $headers = ['Pillar', 'Pillar Name', 'Material Code', 'Brand', 'Max Value %', 'ZSLP', 'Valid From', 'Valid To'];
        
        foreach ($headers as $col => $hdr) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $hdr);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE0E0E0');
        }

        // Add sample data with proper date formats
        $samples = [
            [20, 'Gen. Trade', 'RG10271', 'RIDGID', 20, 16400, '2025-06-18', '9999-12-31'],
            [20, 'Gen. Trade', 'RG10291', 'RIDGID', 20, 16100, '2025-06-18', '9999-12-31'],
            [70, 'New Market', 'ST14302', 'STANLEY', 15, 34300, '2025-06-18', '2026-12-31'],
        ];
        
        $row = 2;
        foreach ($samples as $sample) {
            foreach ($sample as $col => $val) {
                $sheet->setCellValue(chr(65 + $col) . $row, $val);
            }
            $row++;
        }
        
        // Auto-size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $writer = new XlsxWriter($spreadsheet);
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, 'discount_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);
    }
    

    // ── Upload Modal ────────────────────────────────────────────────────────
    public function openUploadModal(): void
    {
        $this->uploadFile = null;
        $this->showUpload = true;
        $this->resetErrorBag('uploadFile');
    }

    public function closeUploadModal(): void
    {
        $this->showUpload = false;
        $this->uploadFile = null;
        $this->resetErrorBag('uploadFile');
    }

    public function closeSaveConfirm(): void  { $this->showSaveConfirm  = false; }
    public function closeDeleteConfirm(): void { $this->showDeleteConfirm = false; }

    public function render()
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $this->pillarOptions = Pillar::dropdown();

        // Use v_discount_list directly. The view exposes product_brand and pillar_number,
        // while the Blade expects brand and pillar. Alias them here without referencing
        // a non-existing brand column from the view.
        $sortMap = [
            'pillar'        => 'pillar_number',
            'brand'         => 'product_brand',
            'material_code' => 'material_code',
            'max_value_pct' => 'max_value_pct',
            'zslp'          => 'zslp',
            'valid_from'    => 'valid_from',
            'valid_to'      => 'valid_to',
            'is_active'     => 'is_active',
        ];

        $sortColumn = $sortMap[$this->sortField] ?? 'pillar_number';

        $baseQuery = DB::table('v_discount_list')
            ->select([
                'id',
                'product_id',
                'pillar_id',
                'max_value_pct',
                'zslp',
                'valid_from',
                'valid_to',
                'is_active',
                'notes',
                'created_at',
                'updated_at',
                DB::raw('COALESCE(material_code, "") as material_code'),
                DB::raw('COALESCE(material_description, "") as material_description'),
                DB::raw('COALESCE(product_brand, "") as brand'),
                DB::raw('pillar_number as pillar'),
                'pillar_number',
                DB::raw('COALESCE(pillar_name, "") as pillar_name'),
            ])
            // ->where('is_active', 1)
            ->when($this->search, function ($q) {
                $q->where(function ($query) {
                    $query->where('material_code', 'like', "%{$this->search}%")
                        ->orWhere('material_description', 'like', "%{$this->search}%")
                        ->orWhere('product_brand', 'like', "%{$this->search}%");
                });
            })
            ->when($this->filterPillar, fn($q) => $q->where('pillar_number', (string) $this->filterPillar));

        $baseQuery->orderBy($sortColumn, $this->sortDirection);

        $discounts = $baseQuery->paginate($this->perPage);

        // Add validity flag without calling the DB function per visible row.
        $discounts->getCollection()->transform(function ($item) {
            $item->is_currently_valid = $this->isDiscountValid($item);
            return $item;
        });

        return view('livewire.maintenance.discount-list', compact('discounts'))
            ->layout('layouts.app', ['title' => 'Discount Maintenance']);
    }

}