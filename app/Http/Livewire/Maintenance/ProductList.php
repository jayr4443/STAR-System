<?php

namespace App\Http\Livewire\Maintenance;

use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

class ProductList extends Component
{
    use WithPagination, WithFileUploads;

    // Sorting and pagination properties
    public string $search = '';
    public string $filterCat = '';
    public int $perPage = 10;
    public string $sortField = 'material_code';
    public string $sortDirection = 'asc';
    
    public bool $showForm = false;
    
    // Upload properties
    public $uploadFile = null;
    public bool $showUpload = false;
    public string $uploadResult = '';
    public bool $uploadSuccess = false;

    // Confirm modal
    public bool $showSaveConfirm = false;
    public bool $showDeleteConfirm = false;
    public string $confirmTitle = '';
    public string $confirmMessage = '';
    public ?int $deleteId = null;

    // Form fields
    public ?int $editId = null;
    public string $material_code = '';
    public string $material_description = '';
    public string $brand = '';
    public string $category = '';
    public string $unit_of_measure = 'PC';
    public string $storage_location = '';
    public bool $is_active = true;
    public string $notes = '';

    // Define sortable fields
    protected array $sortableFields = [
        'material_code', 'material_description', 'brand', 
        'category', 'unit_of_measure', 'is_active'
    ];

    protected array $rules = [
        'material_code' => 'required|string|max:50',
        'material_description' => 'required|string|max:255',
        'brand' => 'required|string|max:100',
        'category' => 'required|string|max:100',
        'unit_of_measure' => 'required|string|max:10',
        'storage_location' => 'required|string|max:20',
        'is_active' => 'boolean',
        'notes' => 'nullable|string|max:500',
    ];

    // Reset pagination when filters change
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterCat(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    // Sorting method
    public function sortBy(string $field): void
    {
        // Check if field is sortable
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

    public function openCreate(): void
    {
        $this->reset(['editId','material_code','material_description','brand','category','unit_of_measure','storage_location','notes']);
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $p = Product::findOrFail($id);
        $this->editId = $p->id;
        $this->material_code = $p->material_code;
        $this->material_description = $p->material_description;
        $this->brand = $p->brand;
        $this->category = $p->category;
        $this->unit_of_measure = $p->unit_of_measure;
        $this->storage_location = $p->storage_location ?? '';
        $this->is_active = $p->is_active;
        $this->notes = $p->notes ?? '';
        $this->showForm = true;
    }

    public function promptSave(): void
    {
        $this->validate();
        $this->confirmTitle = $this->editId ? 'Update Material?' : 'Create Material?';
        $this->confirmMessage = 'Material <strong>' . e($this->material_code) . '</strong> · ' . e($this->material_description);
        $this->showSaveConfirm = true;
    }

    public function save(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $this->showSaveConfirm = false;

        $uniqueRule = $this->editId
            ? 'unique:tbl_products,material_code,' . $this->editId
            : 'unique:tbl_products,material_code';

        $this->validate(array_merge($this->rules, [
            'material_code' => "required|string|max:50|{$uniqueRule}",
        ]));

        $data = [
            'material_code' => strtoupper($this->material_code),
            'material_description' => $this->material_description,
            'brand' => $this->brand,
            'category' => $this->category ?: null,
            'unit_of_measure' => strtoupper($this->unit_of_measure),
            'storage_location' => $this->storage_location ?: null,
            'is_active' => $this->is_active,
            'notes' => $this->notes ?: null,
        ];

        if ($this->editId) {
            $product = Product::findOrFail($this->editId);
            $oldValues = $product->getOriginal();
            $product->update($data);
            \App\Services\AuditLog::maintenance(Product::class, $product->id, 'update_product', 'Product updated: ' . $product->material_code, $oldValues, $product->fresh()->toArray());
            session()->flash('success', 'Product updated successfully.');
        } else {
            $product = Product::create($data);
            \App\Services\AuditLog::maintenance(Product::class, $product->id, 'create_product', 'Product created: ' . $product->material_code, [], $product->toArray());
            session()->flash('success', 'Product created successfully.');
        }

        $this->showForm = false;
        $this->resetPage();
    }

    public function cancelSave(): void
    {
        $this->showSaveConfirm = false;
    }

    // ========== DELETE METHODS ==========
    
    /**
     * Called from the Delete button in the table - opens confirmation modal
     */
    public function confirmDelete(int $id): void
    {
        $p = Product::findOrFail($id);
        $this->deleteId = $id;
        $this->confirmTitle = 'Delete Material?';
        $this->confirmMessage = 'Material <strong>' . e($p->material_code) . '</strong> - ' . e($p->material_description) . ' will be set to inactive.';
        $this->showDeleteConfirm = true;
    }

    /**
     * Called when user confirms deletion in the modal
     */
    // public function deleteProduct(): void
    // {
    //     abort_unless(Auth::user()->isAdmin(), 403);
        
    //     try {
    //         $product = Product::findOrFail($this->deleteId);
    //         $materialCode = $product->material_code;
            
    //         // Delete associated prices first (foreign key constraint)
    //         $priceCount = $product->prices()->count();
    //         if ($priceCount > 0) {
    //             $product->prices()->update(['is_active' => false]);
    //         }
            
    //         $oldValues = $product->toArray();

    //         // Delete the product
    //         $product->update(['is_active' => false]);
    //         \App\Services\AuditLog::maintenance(Product::class, $this->deleteId, 'deactivate_product', "Product deactivated: {$materialCode}", $oldValues, ['deleted_price_count' => $priceCount]);
            
    //         $this->showDeleteConfirm = false;
    //         $this->deleteId = null;
            
    //         session()->flash('success', "Product '{$materialCode}' removed successfully." . ($priceCount > 0 ? " Also deleted {$priceCount} price record(s)." : ""));
    //         $this->resetPage();
            
    //     } catch (\Exception $e) {
    //         session()->flash('error', 'Failed to delete product: ' . $e->getMessage());
    //         $this->showDeleteConfirm = false;
    //     }
    // }

    /**
     * Called when user cancels deletion
     */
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
        $sheet->setTitle('Product Template');

        $headers = [
            'Material Number',
            'Material Description',
            'BUN',
            'Brand',
            'Brand (V)',
            'Warehouse',
            'Notes'
        ];
        
        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE0E0E0');
        }

        // Add sample data
        $samples = [
            ['3M000019', 'SB TC SCRUB PAD JNP 80X105MM', 'PC', '3M', '3M', '1001', ''],
            ['3M000026', 'SB TC SCRUBBING PAD JNP 100X150MM', 'PC', '3M', '3M', '1001', ''],
            ['3M000033', 'SB TC SCRUB PAD 3 PACKS JNP 100MM X150MM', 'PAC', '3M', '3M', '1001', ''],
        ];
        
        $row = 2;
        foreach ($samples as $sample) {
            foreach ($sample as $col => $value) {
                $sheet->setCellValue(chr(65 + $col) . $row, $value);
            }
            $row++;
        }
        
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $writer = new XlsxWriter($spreadsheet);
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, 'product_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);
    }

    /* -------------------------
        UPLOAD PRODUCTS
    --------------------------*/
    // ── Upload Modal ────────────────────────────────────────────────────────
    public function openUploadModal(): void
    {
        $this->uploadFile = null;
        $this->showUpload = true;
        $this->resetErrorBag('uploadFile');
    }

    public function closeUploadModal()
    {
        $this->showUpload = false;
        $this->reset('uploadFile');
    }

    public function uploadProducts(): void
    {
        set_time_limit(1200);
        ini_set('memory_limit', '1024M');
        abort_unless(Auth::user()->isAdmin(), 403);
        
        $this->validate([
            'uploadFile' => 'required|file|mimes:xlsx,xls,csv|max:20480'
        ]);

        $path = $this->uploadFile->getRealPath();
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $headerRow = array_shift($rows);
        
        $columnMap = [];
        foreach ($headerRow as $index => $header) {
            $headerLower = strtolower(trim($header));
            if (str_contains($headerLower, 'material number')) {
                $columnMap['material_code'] = $index;
            } elseif (str_contains($headerLower, 'material description')) {
                $columnMap['material_description'] = $index;
            } elseif (str_contains($headerLower, 'bun') || str_contains($headerLower, 'uom')) {
                $columnMap['unit_of_measure'] = $index;
            } elseif (str_contains($headerLower, 'brand') && !str_contains($headerLower, '(v)') && $headerLower !== 'brand(v)') {
                $columnMap['brand'] = $index;
            } elseif (str_contains($headerLower, 'brand (v)') || str_contains($headerLower, 'brand(v)')) {
                $columnMap['category'] = $index;
            } elseif (str_contains($headerLower, 'warehouse') || str_contains($headerLower, 'storage')) {
                $columnMap['storage_location'] = $index;
            } elseif (str_contains($headerLower, 'notes')) {
                $columnMap['notes'] = $index;
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $columnMap, &$created, &$updated, &$skipped, &$errors) {
            
            foreach ($rows as $rowIndex => $row) {
                if (empty(array_filter($row))) {
                    $skipped++;
                    continue;
                }

                $materialCode = isset($columnMap['material_code']) ? strtoupper(trim($row[$columnMap['material_code']] ?? '')) : '';
                $materialDesc = isset($columnMap['material_description']) ? trim($row[$columnMap['material_description']] ?? '') : '';
                $uom = isset($columnMap['unit_of_measure']) ? strtoupper(trim($row[$columnMap['unit_of_measure']] ?? 'PC')) : 'PC';
                $brand = isset($columnMap['brand']) ? trim($row[$columnMap['brand']] ?? '') : '';
                $category = isset($columnMap['category']) ? trim($row[$columnMap['category']] ?? '') : '';
                $storageLocation = isset($columnMap['storage_location']) ? trim($row[$columnMap['storage_location']] ?? '') : '';
                $notes = isset($columnMap['notes']) ? trim($row[$columnMap['notes']] ?? '') : '';

                if (empty($materialCode)) {
                    $skipped++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Material Number is required";
                    continue;
                }

                if (empty($materialDesc)) {
                    $skipped++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Material Description is required for '{$materialCode}'";
                    continue;
                }

                if (empty($brand)) {
                    $skipped++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Brand is required for '{$materialCode}'";
                    continue;
                }

                // If category is empty, set a default value or empty string
                if (empty($category)) {
                    $category = ''; // Or set a default like 'Uncategorized'
                }

                $existingProduct = Product::where('material_code', $materialCode)->first();

                $productData = [
                    'material_code' => $materialCode,
                    'material_description' => $materialDesc,
                    'brand' => $brand,
                    'category' => $category, // Don't use null, use empty string
                    'unit_of_measure' => $uom,
                    'storage_location' => $storageLocation ?: null,
                    'is_active' => true,
                    'notes' => $notes ?: null,
                ];

                if ($existingProduct) {
                    $existingProduct->update($productData);
                    $updated++;
                } else {
                    Product::create($productData);
                    $created++;
                }
            }
        });

        $this->uploadFile = null;
        $this->showUpload = false;
        $this->uploadSuccess = true;

        $message = "Import complete: {$created} created, {$updated} updated, {$skipped} skipped.";
        if (!empty($errors)) {
            $message .= " Errors: " . implode('; ', array_slice($errors, 0, 5));
            session()->flash('error', $message);
        } else {
            session()->flash('success', $message);
        }
        
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        
        try {
            $products = DB::table('v_product_list')
                ->when($this->search, fn($q) => $q->where(function($query) {
                    $query->where('material_code', 'like', "%{$this->search}%")
                        ->orWhere('material_description', 'like', "%{$this->search}%")
                        ->orWhere('brand', 'like', "%{$this->search}%");
                }))
                ->when($this->filterCat, fn($q) => $q->where('category', $this->filterCat))
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate($this->perPage);
        } catch (\Exception $e) {
            // Fallback to Eloquent if view doesn't exist
            $products = Product::withCount('prices')
                ->when($this->search, fn($q) => $q->where(function($query) {
                    $query->where('material_code', 'like', "%{$this->search}%")
                        ->orWhere('material_description', 'like', "%{$this->search}%")
                        ->orWhere('brand', 'like', "%{$this->search}%");
                }))
                ->when($this->filterCat, fn($q) => $q->where('category', $this->filterCat))
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate($this->perPage);
        }

        $categories = Product::distinct()->pluck('category')->filter()->sort();

        return view('livewire.maintenance.product-list', compact('products', 'categories'))
            ->layout('layouts.app', ['title' => 'Product Maintenance']);
    }
}