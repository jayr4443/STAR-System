<?php

namespace App\Http\Livewire\Maintenance;

use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Pillar;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Carbon\Carbon;

class PriceList extends Component
{
    use WithPagination, \Livewire\WithFileUploads;

    // Sorting and pagination properties
    public string $search = '';
    public string $filterPillar = '';
    public int $perPage = 10;
    public string $sortField = 'material_code';
    public string $sortDirection = 'asc';

    public bool $showForm = false;
    public bool $showDeleteModal = false;
    public ?int $deleteId = null;

    // Material suggestion
    public string $material_search = '';
    public array $materialSuggestions = [];
    public bool $showMatSuggest = false;

    public ?int $editId = null;

    // Pillar properties
    // public string $pillar_key = '';
    public string $pillar_number = '';
    public string $pillar_name = '';
    public string $material_code = '';
    public string $unit_price = '';
    public string $unit_of_measure = 'PC';
    public bool $isUoMReadOnly = false;

    public ?string $effective_from = '';
    public ?string $effective_to = '9999-12-31';
    public bool $is_active = true;

    public string $margin_limit = '0';
    public string $discount_zds1_max = '0';
    public string $discount_zds2_max = '0';
    public string $discount_zds3_max = '0';
    public string $notes = '';

    public $uploadFile = null;
    public bool $showUpload = false;

    public bool $showSaveConfirm = false;
    public bool $showDeleteConfirm = false;

    public string $confirmTitle = '';
    public string $confirmMessage = '';

    // Add property for pillars dropdown
    public $pillarsList = [];

    // Define sortable fields
    protected array $sortableFields = [
        'pillar_number', 'pillar_name', 'material_code',
        'unit_of_measure', 'unit_price', 'effective_from',
        'effective_to', 'is_active'
    ];

    // Update rules to use pillar_key
    protected array $rules = [
        'pillar_number' => 'required|exists:tbl_pillars,pillar_number',
        'material_code' => 'required|string|exists:tbl_products,material_code',
        'unit_price' => 'required|numeric|min:0',
        'unit_of_measure' => 'required|string|max:10',
        'effective_from' => 'required|date',
        'effective_to' => 'nullable|date|after_or_equal:effective_from',
        'margin_limit' => 'required|numeric|min:0|max:100',
        'discount_zds1_max' => 'required|numeric|min:0|max:100',
        'discount_zds2_max' => 'required|numeric|min:0|max:100',
        'discount_zds3_max' => 'required|numeric|min:0|max:100',
        'is_active' => 'boolean',
    ];

    public function updatedPillarNumber(): void
    {
        $pillar = Pillar::where('pillar_number', (int) $this->pillar_number)->first();

        $this->pillar_name = $pillar?->pillar_name ?? '';
    }

    /* -------------------------
        LIVEWIRE HELPERS
    --------------------------*/

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterPillar(): void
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
                ->get(['material_code', 'material_description', 'unit_of_measure', 'brand'])
                ->toArray();
            $this->showMatSuggest = true;
        } else {
            $this->materialSuggestions = [];
            $this->showMatSuggest = false;
        }
    }

    public function selectMaterial($code, $uom = null): void
    {
        $this->material_code = $code;
        $this->material_search = $code;

        // Auto-fill UoM from product and make it read-only
        $product = Product::where('material_code', $code)->first();
        if ($product) {
            $this->unit_of_measure = $product->unit_of_measure ?: 'PC';
            $this->isUoMReadOnly = true;
        }

        $this->showMatSuggest = false;
    }

    // Updated to get pillar data from pillar_key
    // public function updatedPillarKey(): void
    // {
    //     if (!empty($this->pillar_key)) {
    //         $pillar = Pillar::where('pillar_key', $this->pillar_key)->first();
    //         if ($pillar) {
    //             $this->pillar_number = $pillar->pillar_number;
    //             $this->pillar_name = $pillar->pillar_name;
    //         }
    //     } else {
    //         $this->pillar_number = '';
    //         $this->pillar_name = '';
    //     }
    // }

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

    /* -------------------------
        FORM ACTIONS
    --------------------------*/

    public function openCreateModal(): void
    {
        $this->reset([
            'editId',
            'material_code',
            'material_search',
            'unit_price',
            'margin_limit',
            'notes',
            'discount_zds1_max',
            'discount_zds2_max',
            'discount_zds3_max',
            'pillar_number',
            'pillar_name',
        ]);

        $this->materialSuggestions = [];
        $this->showMatSuggest = false;
        $this->isUoMReadOnly = false;

        $defaultPillar = Pillar::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->first();

        if ($defaultPillar) {
            $this->pillar_number = (string) $defaultPillar->pillar_number;
            $this->pillar_name = $defaultPillar->pillar_name;
        }

        $this->unit_of_measure = 'PC';
        $this->effective_from = now()->format('Y-m-d');
        $this->effective_to = '9999-12-31';
        $this->is_active = true;

        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $p = ProductPrice::findOrFail($id);

        $pillar = Pillar::where('pillar_number', (int) $p->pillar_number)->first();

        $this->editId = $p->id;
        $this->pillar_number = (string) $p->pillar_number;
        $this->pillar_name = $pillar?->pillar_name ?? '';

        $this->material_code = $p->material_code;
        $this->material_search = $p->material_code;
        $this->unit_price = $p->unit_price;
        $this->unit_of_measure = $p->unit_of_measure ?? 'PC';
        $this->isUoMReadOnly = true;

        $this->margin_limit = $p->margin_limit;
        $this->discount_zds1_max = $p->discount_zds1_max;
        $this->discount_zds2_max = $p->discount_zds2_max;
        $this->discount_zds3_max = $p->discount_zds3_max;

        $this->effective_from = optional($p->effective_from)->format('Y-m-d') ?: '';
        $this->effective_to = optional($p->effective_to)->format('Y-m-d') ?: '9999-12-31';

        $this->is_active = $p->is_active;
        $this->notes = $p->notes ?? '';

        $this->showForm = true;
    }

    public function promptSave(): void
    {
        $product = Product::where('material_code', strtoupper($this->material_code))->first();

        if (!$product && !empty($this->material_code)) {
            session()->flash('error', 'Material code not found. Please select from suggestions.');
            return;
        }

        $pillar = Pillar::where('pillar_number', (int) $this->pillar_number)->first();

        if (!$pillar) {
            session()->flash('error', 'Selected pillar not found.');
            return;
        }

        $this->pillar_name = $pillar->pillar_name;

        $this->validate();

        $pillarDisplay = $pillar->pillar_number . ' – ' . $pillar->pillar_name;

        $this->confirmTitle = $this->editId ? 'Update List Price?' : 'Create List Price?';
        $this->confirmMessage = 'Material <strong>' . strtoupper($this->material_code) . '</strong> · Pillar <strong>' . e($pillarDisplay) . '</strong> · Amount ₱<strong>' . number_format((float) $this->unit_price, 2) . '</strong>';

        $this->showSaveConfirm = true;
    }

    public function save(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $this->showSaveConfirm = false;

        $product = Product::where('material_code', strtoupper($this->material_code))->first();

        if (!$product) {
            session()->flash('error', 'Material code not found in Product List. Please add it first.');
            $this->showForm = false;
            return;
        }

        $pillar = Pillar::where('pillar_number', (int) $this->pillar_number)->first();

        if (!$pillar) {
            session()->flash('error', 'Selected pillar not found.');
            return;
        }

        $this->pillar_name = $pillar->pillar_name;
        $this->unit_of_measure = $product->unit_of_measure ?: $this->unit_of_measure;

        $this->validate();

        $data = [
            'product_id' => $product->id,
            'pillar_id' => $pillar->id,
            'unit_price' => (float) $this->unit_price,
                        'margin_limit' => (float) $this->margin_limit,
            'discount_zds1_max' => (float) $this->discount_zds1_max,
            'discount_zds2_max' => (float) $this->discount_zds2_max,
            'discount_zds3_max' => (float) $this->discount_zds3_max,
            'effective_from' => $this->effective_from,
            'effective_to' => $this->effective_to ?: null,
            'is_active' => $this->is_active,
            'notes' => $this->notes ?: null,
            'created_by' => Auth::id(),
        ];

        if ($this->editId) {
            $price = ProductPrice::findOrFail($this->editId);
            $oldValues = $price->getOriginal();
            $price->update($data);
            \App\Services\AuditLog::maintenance(ProductPrice::class, $price->id, 'update_price', 'List price updated: ' . $price->material_code, $oldValues, $price->fresh()->toArray());
            session()->flash('success', 'List price updated successfully.');
        } else {
            if ($this->is_active) {
                ProductPrice::where('product_id', $data['product_id'])
                    ->where('pillar_id', $data['pillar_id'])
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $price = ProductPrice::create($data);
            \App\Services\AuditLog::maintenance(ProductPrice::class, $price->id, 'create_price', 'List price created: ' . $price->material_code, [], $price->toArray());
            session()->flash('success', 'List price created successfully.');
        }

        $this->showForm = false;
        $this->resetPage();
    }

    public function cancelSave(): void
    {
        $this->showSaveConfirm = false;
    }

    /* -------------------------
        DELETE METHODS
    --------------------------*/

    // public function confirmDelete(int $id): void
    // {
    //     $price = ProductPrice::findOrFail($id);

    //     $pillar = Pillar::where(
    //         'pillar_number',
    //         $price->pillar_number
    //     )->first();

    //     $pillarDisplay = $pillar
    //         ? $pillar->pillar_number . ' - ' . $pillar->pillar_name
    //         : $price->pillar_number;

    //     $this->deleteId = $id;
    //     $this->confirmTitle = 'Delete Price Record?';
    //     $this->confirmMessage =
    //         'Material <strong>' . e($price->material_code) .
    //         '</strong> · Pillar <strong>' . e($pillarDisplay) .
    //         '</strong> · Price <strong>₱' .
    //         number_format($price->unit_price, 2) .
    //         '</strong> will be permanently deleted.';

    //     $this->showDeleteConfirm = true;
    // }

    public function deletePrice(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            $price = ProductPrice::findOrFail($this->deleteId);
            $materialCode = $price->material_code;
            $oldValues = $price->toArray();

            $price->update(['is_active' => false]);
            \App\Services\AuditLog::maintenance(ProductPrice::class, $this->deleteId, 'deactivate_price', "List price deactivated: {$materialCode}", $oldValues);

            $this->showDeleteConfirm = false;
            $this->deleteId = null;

            session()->flash('success', "Price record for '{$materialCode}' removed successfully.");
            $this->resetPage();

        } catch (\Exception $e) {
            session()->flash('error', 'Failed to delete price record: ' . $e->getMessage());
            $this->showDeleteConfirm = false;
        }
    }

    public function cancelDelete(): void
    {
        $this->showDeleteConfirm = false;
        $this->deleteId = null;
    }

    /* -------------------------
        DOWNLOAD TEMPLATE
    --------------------------*/

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Price List Template');

        $headers = ['pillar_id', 'product_id', 'unit_price', 'effective_from', 'effective_to', 'margin_limit', 'discount_zds1_max', 'discount_zds2_max', 'discount_zds3_max'];
        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
        }

        $sheet->fromArray([[1, 1, 100.00, now()->format('Y-m-d'), '9999-12-31', 0, 0, 0, 0]], null, 'A2');
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new XlsxWriter($spreadsheet);
        return response()->streamDownload(function () use ($writer) { $writer->save('php://output'); }, 'price_list_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);
    }

    /* -------------------------
        UPLOAD - FIXED VERSION
    --------------------------*/

    public function uploadPrices(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        // Increase time limit to handle large files
        set_time_limit(1200); // 20 minutes max
        
        // Increase memory limit
        ini_set('memory_limit', '1024M');
        $this->validate([
            "uploadFile" => "required|file|mimes:xlsx,xls,csv|max:20480"
        ]);

        try {
            $path = $this->uploadFile->getRealPath();
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false); // indexed 0-based, formatted values
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if (empty($rows) || count($rows) < 2) {
                throw new \Exception('File is empty or has no data rows.');
            }

            // Remove header row
            array_shift($rows);

            \Log::info('Upload - Total data rows:', [count($rows)]);

            // FIX: Load ALL active pillars and build TWO lookup maps:
            //   1. by pillar_number (INT cast) for the upload lookup
            //   2. by pillar_key for the deactivation query
            $pillars = Pillar::where('is_active', true)->get();

            if ($pillars->isEmpty()) {
                throw new \Exception('No active pillars found in the system. Please add pillars first.');
            }

            // FIX: Key by string representation of pillar_number to avoid type mismatch
            // The spreadsheet value comes in as a string; cast both sides to int for comparison
            $pillarByNumber = [];
            foreach ($pillars as $pillar) {
                $pillarByNumber[(int)$pillar->pillar_number] = $pillar;
            }

            $created = 0;
            $updated = 0;
            $skipped = 0;
            $errors  = [];

            DB::transaction(function () use ($rows, $pillarByNumber, &$created, &$updated, &$skipped, &$errors) {

                foreach ($rows as $rowIndex => $row) {
                    $rowNumber = $rowIndex + 2; // +2 because header was row 1

                    // Skip completely empty rows
                    if (empty(array_filter($row, fn($v) => $v !== null && $v !== ''))) {
                        $skipped++;
                        continue;
                    }

                    // Column mapping (0-based): pillar_id, product_id, unit_price, effective_from, effective_to, margin_limit, zds1_max, zds2_max, zds3_max
                    $pillarIdRaw     = trim((string)($row[0] ?? ''));
                    $productIdRaw    = trim((string)($row[1] ?? ''));
                    $amountRaw       = trim((string)($row[2] ?? '0'));
                    $validFromRaw    = $row[3] ?? null;
                    $validToRaw      = $row[4] ?? null;
                    $marginRaw       = trim((string)($row[5] ?? '0'));
                    $zds1Raw         = trim((string)($row[6] ?? '0'));
                    $zds2Raw         = trim((string)($row[7] ?? '0'));
                    $zds3Raw         = trim((string)($row[8] ?? '0'));
                    $pillarNumberRaw = $pillarIdRaw;
                    $materialCode = $productIdRaw;

                    \Log::info("Row {$rowNumber}: pillar_id='{$pillarIdRaw}', product_id='{$productIdRaw}', Amount='{$amountRaw}'");

                    $pillar = Pillar::find((int)$pillarIdRaw);
                    $product = Product::find((int)$productIdRaw);
                    if (!$pillar || !$product) {
                        $skipped++;
                        $errors[] = "Row {$rowNumber}: valid pillar_id and product_id are required.";
                        continue;
                    }

                    // Parse amount — handles currency symbols, commas, etc.
                    $amount = $this->parseCurrencyValue($amountRaw);

                    if ($amount <= 0) {
                        $skipped++;
                        $errors[] = "Row {$rowNumber}: Amount must be greater than 0 (got: '{$amountRaw}').";
                        continue;
                    }

                    // Parse dates
                    $validFrom = $this->parseDateValue($validFromRaw);
                    $validTo   = $this->parseDateValue($validToRaw);

                    if (!$validFrom) {
                        $validFrom = now()->format('Y-m-d');
                        $errors[]  = "Row {$rowNumber}: Invalid or missing Valid From — defaulted to {$validFrom}.";
                    }
                    if (!$validTo) {
                        $validTo = '9999-12-31';
                    }


                    // Check for existing record matching material + pillar_key + effective_from
                    $existingPrice = ProductPrice::where('product_id', $product->id)
                        ->where('pillar_id', $pillar->id)
                        ->where('effective_from', $validFrom)
                        ->first();

                    $priceData = [
                        'product_id'        => $product->id,
                        'pillar_id'         => $pillar->id,
                        'unit_price'        => $amount,
                                                'margin_limit'      => (float)$marginRaw,
                        'discount_zds1_max' => (float)$zds1Raw,
                        'discount_zds2_max' => (float)$zds2Raw,
                        'discount_zds3_max' => (float)$zds3Raw,
                        'effective_from'    => $validFrom,
                        'effective_to'      => $validTo,
                        'is_active'         => true,
                        'created_by'        => Auth::id(),
                    ];

                    if ($existingPrice) {
                        $existingPrice->update($priceData);
                        $updated++;
                        \Log::info("Row {$rowNumber}: Updated existing price for {$materialCode}");
                    } else {
                        // Deactivate previous active prices for this material + pillar combo
                        ProductPrice::where('product_id', $product->id)
                            ->where('pillar_id', $pillar->id)
                            ->where('is_active', true)
                            ->update(['is_active' => false]);

                        ProductPrice::create($priceData);
                        $created++;
                        \Log::info("Row {$rowNumber}: Created new price for {$materialCode}");
                    }
                }
            });

            $this->uploadFile = null;
            $this->showUpload = false;

            $message = "Import complete: {$created} created, {$updated} updated, {$skipped} skipped.";
            if (!empty($errors)) {
                // Show warnings (non-fatal notices like date fallbacks) alongside the summary
                $errorSummary = implode(' | ', array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $errorSummary .= ' … and ' . (count($errors) - 5) . ' more (check logs).';
                }
                session()->flash('warning', $message . ' Notes: ' . $errorSummary);
            } else {
                session()->flash('success', $message);
            }

            $this->resetPage();
            $this->search      = '';
            $this->filterPillar = '';

        } catch (\Exception $e) {
            \Log::error('Upload failed: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());
            session()->flash('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function refreshPrices(): void
    {
        // Triggers a re-render
    }

    // Helper: parse date values (handles m/d/Y, Y-m-d, Excel numeric dates)
    private function parseDateValue($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Already a DateTime object
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        // Excel numeric serial date
        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$value)->format('Y-m-d');
            } catch (\Exception $e) {
                // fall through
            }
        }

        $dateString = trim((string)$value);

        // Y-m-d
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $dateString)->format('Y-m-d');
            } catch (\Exception $e) { /* fall through */ }
        }

        // m/d/Y (e.g. 06/18/2025)
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $dateString)) {
            try {
                return Carbon::createFromFormat('m/d/Y', $dateString)->format('Y-m-d');
            } catch (\Exception $e) { /* fall through */ }
        }

        // m/d/Y H:i:s
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4} \d{2}:\d{2}:\d{2}$/', $dateString)) {
            try {
                return Carbon::createFromFormat('m/d/Y H:i:s', $dateString)->format('Y-m-d');
            } catch (\Exception $e) { /* fall through */ }
        }

        // Generic fallback
        try {
            return (new \DateTime($dateString))->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    // Helper: parse currency values (strips commas, ₱, $, etc.)
    private function parseCurrencyValue($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float)$value;
        }

        // Strip everything except digits, decimal point, and leading minus
        $cleaned = preg_replace('/[^0-9.\-]/', '', (string)$value);

        // If multiple decimal points, keep only the last one
        if (substr_count($cleaned, '.') > 1) {
            $parts   = explode('.', $cleaned);
            $cleaned = implode('', array_slice($parts, 0, -1)) . '.' . end($parts);
        }

        return (float)$cleaned;
    }

    public function promptDelete(int $id): void
    {
        $this->confirmDelete($id);
    }

    /**
     * Check if price is effective using stored function
     */
    private function isPriceEffective($price): bool
    {
        // Avoid one database function call per visible row. This is the same
        // logic as fn_price_is_effective(), but computed in PHP for faster lists.
        if (empty($price->is_active)) {
            return false;
        }

        $today = date('Y-m-d');
        if (!empty($price->effective_from) && substr((string) $price->effective_from, 0, 10) > $today) {
            return false;
        }
        if (!empty($price->effective_to) && substr((string) $price->effective_to, 0, 10) < $today) {
            return false;
        }

        return true;
    }

    /* -------------------------
        UPLOAD MODAL
    --------------------------*/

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

    public function render()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        // Load pillars for dropdown
        $this->pillarsList = Pillar::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->get();

        $filterPillars = $this->pillarsList;

        try {
            // Try using v_price_list view first
            $prices = DB::table('v_price_list')
                ->when($this->search, function ($q) {
                    $q->where('material_code', 'like', "%{$this->search}%")
                    ->orWhere('material_description', 'like', "%{$this->search}%");
                })
                ->when($this->filterPillar, fn($q) => $q->where('pillar_number', $this->filterPillar))
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate($this->perPage);
        } catch (\Exception $e) {
            // Fallback to vw_product_prices_with_pillar
            $prices = DB::table('vw_product_prices_with_pillar')
                ->when($this->search, function ($q) {
                    $q->where('material_code', 'like', "%{$this->search}%");
                })
                ->when($this->filterPillar, fn($q) => $q->where('pillar_number', $this->filterPillar))
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate($this->perPage);
        }

        // Add effective flag to each price using stored function
        $prices->getCollection()->transform(function ($item) {
            $item->is_currently_effective = $this->isPriceEffective($item);
            return $item;
        });

        return view('livewire.maintenance.price-list', compact('prices', 'filterPillars'))
            ->layout('layouts.app', ['title' => 'List Price Maintenance']);
    }
}