<?php

namespace App\Http\Livewire\Maintenance;

use App\Models\Customer;
use App\Models\Pillar;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

class CustomerList extends Component
{
    use WithPagination, WithFileUploads;

    // Sorting and pagination
    public string $search = '';
    public string $filterPillar = '';
    public int $perPage = 10;
    public string $sortField = 'name';
    public string $sortDirection = 'asc';

    public bool $showForm = false;
    public ?int $deleteId = null;

    // Upload
    public $uploadFile = null;
    public bool $showUpload = false;

    // Form fields
    public ?int $editId = null;
    public string $acct_group = 'Sold-to Party';
    public string $company = '';
    public string $pillar = '';
    public string $pillar_name = '';
    public string $bp_code = '';
    public string $sold_to_bp_code = '';
    public string $title = 'Company';
    public string $name = '';
    public string $address = '';
    public string $postal_code = '';
    public string $tax_id = '';
    public string $payment_terms = '';
    public string $payment_method = '';
    public string $acct_at_customer = '';
    public string $region = '';
    public string $province = '';
    public string $city_municipality = '';
    public string $sales_agent_code = '';
    public string $sales_agent_name = '';
    public string $contact_person = '';
    public string $mobile_number = '';
    public string $tel_number = '';
    public string $email_address = '';
    public bool $is_active = true;
    public string $notes = '';

    // Confirm modals
    public bool $showSaveConfirm = false;
    public bool $showDeleteConfirm = false;
    public string $confirmTitle = '';
    public string $confirmMessage = '';

    // FIX: track whether validation has passed so save() can proceed safely
    private bool $validationPassed = false;

    /** Cached pillar lookup for faster renders/imports. */
    private ?array $pillarCache = null;

    protected array $sortableFields = [
        'bp_code', 'sold_to_bp_code', 'name', 'pillar', 'city_municipality',
        'payment_terms', 'sales_agent_name', 'is_active',
    ];

    protected function rules(): array
    {
        $pillarNumbers = $this->validPillarNumbers();

        $pillarRule = !empty($pillarNumbers)
            ? 'required|in:' . implode(',', $pillarNumbers)
            : 'required|string|max:10';

        return [
            'acct_group'        => 'required|string|max:50',
            'company'           => 'nullable|string|max:20',
            'pillar'            => $pillarRule,
            'bp_code'           => 'required|string|max:20',
            'sold_to_bp_code'   => 'nullable|string|max:20',
            'address'           => 'required|string|max:500',
            'postal_code'       => 'required|string|max:20',
            'tax_id'            => 'required|string|max:50',
            'payment_terms'     => 'required|string|max:100',
            'payment_method'    => 'required|string|max:50',
            'region'            => 'required|string|max:100',
            'province'          => 'required|string|max:100',
            'city_municipality' => 'required|string|max:100',
            'sales_agent_code'  => 'required|string|max:20',
            'sales_agent_name'  => 'required|string|max:100',
            'contact_person'    => 'required|string|max:100',
            'mobile_number'     => 'required|string|max:50',
            'email_address'     => 'required|email|max:150',
            'title'             => 'nullable|string|max:50',
            'name'              => 'required|string|max:255',
            'acct_at_customer'  => 'nullable|string|max:50',
            'tel_number'        => 'nullable|string|max:50',
            'is_active'         => 'boolean',
        ];
    }

    protected array $messages = [
        'name.required'              => 'Customer name is required.',
        'acct_group.required'        => 'Account group is required.',
        'pillar.required'            => 'Pillar is required.',
        'pillar.in'                  => 'Please select a valid pillar.',
        'bp_code.required'           => 'BP Code is required.',
        'sold_to_bp_code.required'   => 'Sold-to BP Code is required for Ship-to Party.',
        'address.required'           => 'Address is required.',
        'postal_code.required'       => 'Postal code is required.',
        'tax_id.required'            => 'TAX ID is required.',
        'payment_terms.required'     => 'Payment terms are required.',
        'payment_method.required'    => 'Payment method is required.',
        'region.required'            => 'Region is required.',
        'province.required'          => 'Province is required.',
        'city_municipality.required' => 'City/Municipality is required.',
        'sales_agent_code.required'  => 'Sales agent code is required.',
        'sales_agent_name.required'  => 'Sales agent name is required.',
        'contact_person.required'    => 'Contact person is required.',
        'mobile_number.required'     => 'Mobile number is required.',
        'email_address.required'     => 'Email address is required.',
        'email_address.email'        => 'Please enter a valid email address.',
    ];

    /* ── Pillar helpers ──────────────────────────────────────────────── */

    private function pillarOptions()
    {
        return Pillar::select('id', 'pillar_number', 'pillar_name')
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->get();
    }

    private function pillarLookup(): array
    {
        if ($this->pillarCache !== null) {
            return $this->pillarCache;
        }

        return $this->pillarCache = Pillar::select('id', 'pillar_number', 'pillar_name')
            ->get()
            ->keyBy(fn($p) => (string) $p->pillar_number)
            ->map(fn($p) => ['id' => $p->id, 'name' => $p->pillar_name])
            ->toArray();
    }

    private function validPillarNumbers(): array
    {
        return array_keys($this->pillarLookup());
    }

    private function pillarId(?string $pillarNumber): ?int
    {
        return $this->pillarLookup()[(string) $pillarNumber]['id'] ?? null;
    }

    /** Get pillar name without calling a DB function on every row/render. */
    private function getCustomerPillarName(?string $pillarNumber): ?string
    {
        if (!$pillarNumber) return null;
        return $this->pillarLookup()[(string) $pillarNumber]['name'] ?? null;
    }

    /* ── Livewire helpers ────────────────────────────────────────────── */

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function updatedSearch(): void       { $this->resetPage(); }
    public function updatedFilterPillar(): void  { $this->resetPage(); }
    public function updatedPerPage(): void       { $this->resetPage(); }

    public function updatedPillar(): void
    {
        $this->pillar_name = $this->getCustomerPillarName($this->pillar) ?? '';
    }

    public function sortBy(string $field): void
    {
        if (!in_array($field, $this->sortableFields)) return;

        $this->sortField     = ($this->sortField === $field)
            ? $this->sortField
            : $field;
        $this->sortDirection = ($this->sortField === $field && $this->sortDirection === 'asc')
            ? 'desc'
            : 'asc';

        if ($this->sortField !== $field) {
            $this->sortField     = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    /* ── Form actions ────────────────────────────────────────────────── */

    public function openCreate(): void
    {
        $this->resetForm();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $c = Customer::findOrFail($id);

        $this->editId           = $c->id;
        $this->acct_group       = $c->acct_group ?? 'Sold-to Party';
        $this->company          = $c->company ?? '';
        $pillarNumber          = $c->pillar ?? $c->pillar_number ?? optional(Pillar::find($c->pillar_id))->pillar_number ?? $c->pillar_id;
        $this->pillar           = (string)$pillarNumber;
        $this->pillar_name      = $c->pillar_name ?? $c->resolved_pillar_name ?? ($this->getCustomerPillarName((string)$pillarNumber) ?? '');
        $this->bp_code          = $c->bp_code ?? '';
        $this->sold_to_bp_code  = $c->sold_to_bp_code ?? '';
        $this->title            = $c->title ?? 'Company';
        $this->name             = $c->name;
        $this->address          = $c->address ?? '';
        $this->postal_code      = $c->postal_code ?? '';
        $this->tax_id           = $c->tax_id ?? '';
        $this->payment_terms    = $c->payment_terms ?? '';
        $this->payment_method   = $c->payment_method ?? '';
        $this->acct_at_customer = $c->acct_at_customer ?? '';
        $this->region           = $c->region ?? '';
        $this->province         = $c->province ?? '';
        $this->city_municipality= $c->city_municipality ?? '';
        $this->sales_agent_code = $c->sales_agent_code ?? '';
        $this->sales_agent_name = $c->sales_agent_name ?? '';
        $this->contact_person   = $c->contact_person ?? '';
        $this->mobile_number    = $c->mobile_number ?? '';
        $this->tel_number       = $c->tel_number ?? '';
        $this->email_address    = $c->email_address ?? '';
        $this->is_active        = (bool)$c->is_active;
        $this->notes            = $c->notes ?? '';

        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * FIX: promptSave() validates FIRST. If validation fails, errors stay visible
     * in the still-open form modal. Only on success does it show the confirm modal.
     */
    public function promptSave(): void
    {
        // Always re-derive pillar_name before validating
        $this->pillar_name = $this->getCustomerPillarName($this->pillar) ?? $this->pillar_name;

        $this->validate();

        if ($this->acct_group === 'Ship-to Party' && trim($this->sold_to_bp_code) === '') {
            $this->addError('sold_to_bp_code', 'Sold-to BP Code is required for Ship-to Party.');
            return;
        }

        if ($this->acct_group === 'Ship-to Party' && trim($this->sold_to_bp_code) === trim($this->bp_code)) {
            $this->addError('sold_to_bp_code', 'Ship-to BP Code cannot be the same as Sold-to BP Code.');
            return;
        }

        $pillarDisplay        = $this->getCustomerPillarName($this->pillar) ?? $this->pillar;
        $this->confirmTitle   = $this->editId ? 'Update Customer?' : 'Create Customer?';
        $this->confirmMessage = 'Customer <strong>' . e($this->name) . '</strong> · Pillar <strong>' . e($pillarDisplay) . ' (' . e($this->pillar) . ')</strong>';
        $this->showSaveConfirm = true;
    }

    /**
     * FIX: save() is called from the CONFIRM modal, not the form directly.
     * It re-validates so data integrity is guaranteed even if state drifted.
     */
    public function save(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        // Re-derive pillar_name in case something changed between prompt and confirm
        $this->pillar_name = $this->getCustomerPillarName($this->pillar) ?? $this->pillar_name;

        // FIX: re-validate before writing to DB
        $this->validate();

        if ($this->acct_group === 'Ship-to Party' && trim($this->sold_to_bp_code) === '') {
            $this->addError('sold_to_bp_code', 'Sold-to BP Code is required for Ship-to Party.');
            $this->showSaveConfirm = false;
            return;
        }

        if ($this->acct_group === 'Ship-to Party' && trim($this->sold_to_bp_code) === trim($this->bp_code)) {
            $this->addError('sold_to_bp_code', 'Ship-to BP Code cannot be the same as Sold-to BP Code.');
            $this->showSaveConfirm = false;
            return;
        }

        $this->showSaveConfirm = false;

        $data = [
            'acct_group'        => $this->acct_group,
            'company'           => $this->company ?: null,
            'pillar_id'         => $this->pillarId((string)$this->pillar),
            'bp_code'           => $this->bp_code ?: null,
            'sold_to_bp_code'   => $this->acct_group === 'Ship-to Party' ? ($this->sold_to_bp_code ?: null) : null,
            'title'             => $this->title ?: null,
            'name'              => $this->name,
            'address'           => $this->address ?: null,
            'postal_code'       => $this->postal_code ?: null,
            'tax_id'            => $this->tax_id ?: null,
            'payment_terms'     => $this->payment_terms ?: null,
            'payment_method'    => $this->payment_method ?: null,
            'acct_at_customer'  => $this->acct_at_customer ?: null,
            'region'            => $this->region ?: null,
            'province'          => $this->province ?: null,
            'city_municipality' => $this->city_municipality ?: null,
            'sales_agent_code'  => $this->sales_agent_code ?: null,
            'sales_agent_name'  => $this->sales_agent_name ?: null,
            'contact_person'    => $this->contact_person ?: null,
            'mobile_number'     => $this->mobile_number ?: null,
            'tel_number'        => $this->tel_number ?: null,
            'email_address'     => $this->email_address ?: null,
            'is_active'         => $this->is_active,
            'notes'             => $this->notes ?: null,
        ];

        if ($this->editId) {
            $customer = Customer::findOrFail($this->editId);
            $oldValues = $customer->getOriginal();
            $customer->forceFill($data)->save();
            \App\Services\AuditLog::maintenance(Customer::class, $customer->id, 'update_customer', 'Customer updated: ' . $customer->name, $oldValues, $customer->fresh()->toArray());
            session()->flash('success', 'Customer updated successfully.');
        } else {
            if (Customer::where('bp_code', $this->bp_code)->exists() || Customer::where('name', $this->name)->exists()) {
                session()->flash('error', 'A customer with this BP Code or name already exists.');
                $this->showForm = false;
                return;
            }
            $customer = new Customer();
            $customer->forceFill($data)->save();
            \App\Services\AuditLog::maintenance(Customer::class, $customer->id, 'create_customer', 'Customer created: ' . $customer->name, [], $customer->toArray());
            session()->flash('success', 'Customer created successfully.');
        }

        $this->showForm = false;
        $this->resetPage();
    }

    public function cancelSave(): void
    {
        $this->showSaveConfirm = false;
    }

    // /* ── Delete ──────────────────────────────────────────────────────── */

    // public function confirmDelete(int $id): void
    // {
    //     $c                    = Customer::findOrFail($id);
    //     $this->deleteId       = $id;
    //     $this->confirmTitle   = 'Deactivate Customer?';
    //     $this->confirmMessage = 'Customer <strong>' . e($c->name) . '</strong> will be set to inactive.';
    //     $this->showDeleteConfirm = true;
    // }

    // public function deleteCustomer(): void
    // {
    //     abort_unless(Auth::user()->isAdmin(), 403);

    //     try {
    //         $customer = Customer::findOrFail($this->deleteId);
    //         $name     = $customer->name;
    //         $oldValues = $customer->toArray();
    //         $customer->update(['is_active' => false]);
    //         \App\Services\AuditLog::maintenance(Customer::class, $this->deleteId, 'deactivate_customer', "Customer deactivated: {$name}", $oldValues);
    //         session()->flash('success', "Customer '{$name}' deactivated successfully.");
    //     } catch (\Exception $e) {
    //         session()->flash('error', 'Failed to deactivate customer: ' . $e->getMessage());
    //     }

    //     $this->showDeleteConfirm = false;
    //     $this->deleteId = null;
    //     $this->resetPage();
    // }

    // public function cancelDelete(): void
    // {
    //     $this->showDeleteConfirm = false;
    //     $this->deleteId = null;
    // }

    /* ── Helpers ─────────────────────────────────────────────────────── */

    private function resetForm(): void
    {
        $this->reset([
            'editId', 'company', 'pillar_name', 'bp_code', 'sold_to_bp_code', 'name',
            'address', 'postal_code', 'tax_id', 'payment_terms',
            'payment_method', 'acct_at_customer', 'region', 'province',
            'city_municipality', 'sales_agent_code', 'sales_agent_name',
            'contact_person', 'mobile_number', 'tel_number',
            'email_address', 'notes',
        ]);
        $this->acct_group = 'Sold-to Party';
        $this->title      = 'Company';
        $this->is_active  = true;

        $defaultPillar     = $this->pillarOptions()->first();
        $this->pillar      = $defaultPillar ? (string)$defaultPillar->pillar_number : '';
        $this->pillar_name = $defaultPillar ? $defaultPillar->pillar_name : '';
    }

    /* ── Download template ───────────────────────────────────────────── */

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Customer Template');

        $headers = [
            'Acct Group', 'Company', 'Pillar', 'Pillar Name', 'BP Code', 'Title',
            'BP CODE EQUAL OF BP CODE Starting (20) Shipto', 'Name', 'Address', 'Postal Code', 'TAX ID', 'Payment Terms',
            'Payment Method', 'Acct at Customer', 'Region', 'Province',
            'City/Municipality', 'Sales Agent Code', 'Sales Agent Name',
            'Contact Person', 'Mobile Number', 'Tel. Number', 'Email Address',
        ];

        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE0E0E0');
        }

        $samples = [
            [
                'Sold-to Party', '1XX', '20', 'Gen. Trade', '6', 'Company',
                '', '3BS ELECTR. & CONSTRUCTION CORP.', '123 Sample St., Quezon City', '1103',
                '500-075-710-000', 'C030', 'Check', '1222000110',
                'NATIONAL CAPITAL REGION', 'METRO MANILA', 'QUEZON CITY',
                '500024', 'JUAN DELA CRUZ', 'MARIA SANTOS', '0917-123-4567',
                '02-8123-4567', 'sample@email.com',
            ],
            [
                'Ship-to Party', '1XX', '20', 'Gen. Trade', '200509', 'Company',
                '7711', 'GAISANO GRAND MALL ANTIQUE', 'BAGUMBAYAN ST BARANGAY 8 POB SAN JOSE DE BUENAVISTA ANTIQUE', '5700',
                '', 'C060 (Payable in 60 days)', 'Check', '1022000410',
                'REG 6 WESTERN VISAYAS', 'ANTIQUE', 'SAN JOSE DE BUENAVISTA',
                '500027', 'JOEL PADIOS', '', '',
                '', '',
            ],
        ];

        $row = 2;
        foreach ($samples as $sample) {
            foreach ($sample as $col => $value) {
                $sheet->setCellValue(chr(65 + $col) . $row, $value);
            }
            $row++;
        }

        foreach (range('A', 'W') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new XlsxWriter($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'customer_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /* ── Upload ──────────────────────────────────────────────────────── */
public function uploadCustomers(): void
{
    abort_unless(Auth::user()->isAdmin(), 403);
    set_time_limit(1200);
    $this->validate([
        'uploadFile' => 'required|file|mimes:xlsx,xls,csv|max:20480',
    ]);

    try {
        $path = $this->uploadFile->getRealPath();
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = $sheet->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if (empty($rows) || count($rows) < 2) {
            throw new \Exception('File is empty or has no data rows.');
        }

        $headerRow = array_shift($rows);

        $columnMap = [];
        $headerList = [];
        
        foreach ($headerRow as $index => $header) {
            if ($header === null || trim((string)$header) === '') {
                continue;
            }
            
            $h = strtolower(trim((string)$header));
            $headerList[$index] = $h;
            
            if (str_contains($h, 'acct group')) {
                $columnMap['acct_group'] = $index;
            } elseif (str_contains($h, 'pillar name')) {
                $columnMap['pillar_name'] = $index;
            } elseif (str_contains($h, 'pillar')) {
                $columnMap['pillar'] = $index;
            } elseif (str_contains($h, 'bp code equal') || str_contains($h, 'starting (20) shipto') || str_contains($h, 'starting 20 shipto') || str_contains($h, 'sold-to bp') || str_contains($h, 'sold_to_bp') || str_contains($h, 'sold to bp') || str_contains($h, 'shipto')) {
                $columnMap['sold_to_bp_code'] = $index;
            } elseif (str_contains($h, 'bp code')) {
                $columnMap['bp_code'] = $index;
            } elseif (str_contains($h, 'sales agent code')) {
                $columnMap['sales_agent_code'] = $index;
            } elseif (str_contains($h, 'sales agent name')) {
                $columnMap['sales_agent_name'] = $index;
            } elseif (str_contains($h, 'contact person')) {
                $columnMap['contact_person'] = $index;
            } elseif (str_contains($h, 'acct at customer')) {
                $columnMap['acct_at_customer'] = $index;
            } elseif (str_contains($h, 'payment terms')) {
                $columnMap['payment_terms'] = $index;
            } elseif (str_contains($h, 'payment method')) {
                $columnMap['payment_method'] = $index;
            } elseif (str_contains($h, 'postal code')) {
                $columnMap['postal_code'] = $index;
            } elseif (str_contains($h, 'tax id') || str_contains($h, 'tax_id')) {
                $columnMap['tax_id'] = $index;
            } elseif (str_contains($h, 'city') || str_contains($h, 'municipality')) {
                $columnMap['city_municipality'] = $index;
            } elseif (str_contains($h, 'province')) {
                $columnMap['province'] = $index;
            } elseif (str_contains($h, 'region')) {
                $columnMap['region'] = $index;
            } elseif (str_contains($h, 'mobile') || str_contains($h, 'mobile number')) {
                $columnMap['mobile_number'] = $index;
            } elseif (str_contains($h, 'tel') || str_contains($h, 'telephone') || str_contains($h, 'phone')) {
                $columnMap['tel_number'] = $index;
            } elseif (str_contains($h, 'email')) {
                $columnMap['email_address'] = $index;
            } elseif (str_contains($h, 'address')) {
                $columnMap['address'] = $index;
            } elseif ($h === 'name' || str_contains($h, 'customer name') || str_contains($h, 'company name')) {
                $columnMap['name'] = $index;
            } elseif (str_contains($h, 'company')) {
                if (!isset($columnMap['company']) && !isset($columnMap['name'])) {
                    $columnMap['company'] = $index;
                }
            } elseif (str_contains($h, 'title')) {
                $columnMap['title'] = $index;
            }
        }

        if (!isset($columnMap['name'])) {
            foreach ($headerRow as $index => $header) {
                if ($header !== null && trim((string)$header) !== '') {
                    $h = strtolower(trim((string)$header));
                    if (str_contains($h, 'name') || str_contains($h, 'company') || str_contains($h, 'customer')) {
                        $columnMap['name'] = $index;
                        break;
                    }
                }
            }
        }

        // Valid pillars
        $validPillars = [10, 20, 30, 70, 80];
        $created = 0; $updated = 0; $skipped = 0; $errors = [];

        $pillarLookup = $this->pillarLookup();

        DB::transaction(function () use ($rows, $columnMap, $validPillars, $pillarLookup, &$created, &$updated, &$skipped, &$errors) {
            foreach ($rows as $rowIndex => $row) {
                $rowNum = $rowIndex + 2;

                if (empty(array_filter($row, fn($v) => $v !== null && $v !== ''))) {
                    $skipped++;
                    continue;
                }

                $get = function(string $key) use ($row, $columnMap) {
                    if (!isset($columnMap[$key])) {
                        return null;
                    }
                    $index = $columnMap[$key];
                    if (!isset($row[$index])) {
                        return null;
                    }
                    $value = trim((string)($row[$index] ?? ''));
                    return $value === '' ? null : $value;
                };

                $name = $get('name');
                
                if (empty($name)) {
                    foreach ($row as $index => $value) {
                        $value = trim((string)$value);
                        if (!empty($value)) {
                            foreach ($columnMap as $key => $colIndex) {
                                if ($colIndex === $index && in_array($key, ['company', 'title', 'contact_person'])) {
                                    $name = $value;
                                    break 2;
                                }
                            }
                        }
                    }
                }

                // ── PILLAR HANDLING ──
                $pillarValue = $get('pillar');
                $pillar = $pillarValue !== null ? (int)$pillarValue : 20;
                
                if (!in_array($pillar, $validPillars)) {
                    if ($pillar == 30 || $pillar == 40 || $pillar == 50) {
                        $pillar = 20;
                    } elseif ($pillar == 60 || $pillar == 80) {
                        $pillar = 70;
                    } else {
                        $pillar = 20;
                    }
                    $errors[] = "Row {$rowNum}: Pillar '{$pillarValue}' mapped to '{$pillar}'.";
                }

                if (empty($name)) {
                    $skipped++;
                    $dataColumns = [];
                    foreach ($row as $idx => $val) {
                        if (!empty(trim((string)$val))) {
                            $headerName = $headerList[$idx] ?? "Column {$idx}";
                            $dataColumns[] = "{$headerName}='".trim((string)$val)."'";
                        }
                    }
                    $dataSummary = !empty($dataColumns) ? ' (Data found: ' . implode(', ', array_slice($dataColumns, 0, 3)) . ')' : '';
                    $errors[] = "Row {$rowNum}: Customer name is required and could not be identified.{$dataSummary}";
                    continue;
                }

                $pillarName = $get('pillar_name') ?: ($pillarLookup[(string)$pillar]['name'] ?? null);

                // ── EMAIL HANDLING - SUPPORT ALL TLDs ──
                $email = $get('email_address');
                
                if ($email !== null && $email !== '') {
                    // Convert to string
                    $email = (string)$email;
                    
                    // Trim whitespace
                    $email = trim($email);
                    
                    // Remove non-printable characters
                    $email = preg_replace('/[\x00-\x1F\x7F]/', '', $email);
                    
                    // Remove spaces within email
                    $email = str_replace(' ', '', $email);
                    
                    // Convert to lowercase
                    $email = strtolower($email);
                    
                    // Handle multiple @ symbols - keep only first
                    if (substr_count($email, '@') > 1) {
                        $parts = explode('@', $email);
                        $email = $parts[0] . '@' . implode('', array_slice($parts, 1));
                    }
                    
                    // Remove invalid characters (keep only valid email chars)
                    // Allowed: letters, numbers, dots, hyphens, underscores, @
                    $email = preg_replace('/[^\w\-.@_]/', '', $email);
                    
                    // ── FIX EMAILS WITHOUT @ ──
                    // If no @ symbol, try to extract domain from the string
                    if (!str_contains($email, '@')) {
                        // Check if it contains a valid TLD
                        $tlds = ['com', 'ph', 'asia', 'org', 'net', 'edu', 'gov', 'mil', 'info', 'biz', 'co', 'io', 'me', 'tv', 'app', 'dev', 'tech'];
                        $foundTld = false;
                        
                        foreach ($tlds as $tld) {
                            if (str_contains($email, '.' . $tld) || str_ends_with($email, $tld)) {
                                $foundTld = true;
                                break;
                            }
                        }
                        
                        if ($foundTld) {
                            // Try to split at the last dot before the TLD
                            $parts = explode('.', $email);
                            if (count($parts) >= 2) {
                                $domain = array_pop($parts);
                                $username = implode('.', $parts);
                                // If username has dot, it might be first.last format
                                $email = $username . '@' . $domain;
                            }
                        }
                    }
                    
                    // ── FIX UNDERSCORES IN DOMAIN ──
                    // Example: pcs_electrical.com → pcs-electrical.com
                    if (str_contains($email, '@')) {
                        $parts = explode('@', $email);
                        $username = $parts[0];
                        $domain = $parts[1] ?? '';
                        
                        // Replace underscores with hyphens in domain only
                        $domain = str_replace('_', '-', $domain);
                        $email = $username . '@' . $domain;
                    }
                    
                    // ── REMOVE MULTIPLE DOTS ──
                    // Fix: username@domain..com → username@domain.com
                    $email = preg_replace('/\.{2,}/', '.', $email);
                    
                    // ── FINAL VALIDATION ──
                    // Store as string, don't reject
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Row {$rowNum}: Email '{$email}' has invalid format but will be saved as provided.";
                    }
                }

                $acctGroup = $get('acct_group') ?: 'Sold-to Party';
                $soldToBpCode = $get('sold_to_bp_code');

                if ($acctGroup === 'Ship-to Party') {
                    if (empty($soldToBpCode)) {
                        $skipped++;
                        $errors[] = "Row {$rowNum}: Ship-to Party '{$name}' requires BP CODE EQUAL OF BP CODE Starting (20) Shipto / Sold-to BP Code.";
                        continue;
                    }
                    if ($soldToBpCode === $get('bp_code')) {
                        $skipped++;
                        $errors[] = "Row {$rowNum}: Ship-to BP Code cannot be the same as Sold-to BP Code.";
                        continue;
                    }
                } else {
                    $soldToBpCode = null;
                }

                $customerData = [
                    'acct_group'        => $acctGroup,
                    'company'           => $get('company'),
                    'pillar_id'         => $pillarLookup[(string)$pillar]['id'] ?? null,
                    'bp_code'           => $get('bp_code'),
                    'sold_to_bp_code'   => $soldToBpCode,
                    'title'             => $get('title'),
                    'name'              => $name,
                    'address'           => $get('address'),
                    'postal_code'       => $get('postal_code'),
                    'tax_id'            => $get('tax_id'),
                    'payment_terms'     => $get('payment_terms'),
                    'payment_method'    => $get('payment_method'),
                    'acct_at_customer'  => $get('acct_at_customer'),
                    'region'            => $get('region'),
                    'province'          => $get('province'),
                    'city_municipality' => $get('city_municipality'),
                    'sales_agent_code'  => $get('sales_agent_code'),
                    'sales_agent_name'  => $get('sales_agent_name'),
                    'contact_person'    => $get('contact_person'),
                    'mobile_number'     => $get('mobile_number'),
                    'tel_number'        => $get('tel_number'),
                    'email_address'     => $email,
                    'is_active'         => true,
                ];

                $bpCode = $get('bp_code');
                $existing = $bpCode ? Customer::where('bp_code', $bpCode)->first() : Customer::where('name', $name)->first();
                if ($existing) {
                    $existing->forceFill($customerData)->save();
                    $updated++;
                } else {
                    $customer = new Customer();
                    $customer->forceFill($customerData)->save();
                    $created++;
                }
            }
        });

        $this->uploadFile = null;
        $this->showUpload = false;

        $message = "Import complete: {$created} created, {$updated} updated, {$skipped} skipped.";
        if (!empty($errors)) {
            $summary = implode(' | ', array_slice($errors, 0, 5));
            if (count($errors) > 5) $summary .= ' … and ' . (count($errors) - 5) . ' more.';
            session()->flash('warning', $message . ' Notes: ' . $summary);
        } else {
            session()->flash('success', $message);
        }

        $this->resetPage();

    } catch (\Exception $e) {
        \Log::error('Customer upload failed: ' . $e->getMessage());
        session()->flash('error', 'Import failed: ' . $e->getMessage());
    }
}

    /* ── Render ──────────────────────────────────────────────────────── */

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

    public function render()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $pillars = $this->pillarOptions();

        $sortColumn = match ($this->sortField) {
            'pillar' => 'pillar_number',
            default  => $this->sortField,
        };

        $viewHasSoldTo = Schema::hasColumn('v_customer_list', 'sold_to_bp_code');

        $allowedSorts = [
            'bp_code', 'name', 'pillar_number', 'city_municipality',
            'payment_terms', 'sales_agent_name', 'is_active',
        ];

        if ($viewHasSoldTo) {
            $allowedSorts[] = 'sold_to_bp_code';
        }

        if (!in_array($sortColumn, $allowedSorts, true)) {
            $sortColumn = 'name';
        }

        $search = trim($this->search);
        $filterPillar = trim((string) $this->filterPillar);

        $select = [
            'c.id', 'c.acct_group', 'c.company', 'c.bp_code',
            'c.title', 'c.name', 'c.address', 'c.postal_code', 'c.tax_id',
            'c.payment_terms', 'c.payment_method', 'c.acct_at_customer',
            'c.region', 'c.province', 'c.city_municipality',
            'c.sales_agent_code', 'c.sales_agent_name', 'c.contact_person',
            'c.mobile_number', 'c.tel_number', 'c.email_address', 'c.is_active',
            'c.pillar_id', 'c.pillar_number', 'c.resolved_pillar_name',
        ];

        if ($viewHasSoldTo) {
            $select[] = 'c.sold_to_bp_code';
        }

        $customers = DB::table('v_customer_list as c')
            ->select($select)
            ->addSelect(DB::raw($viewHasSoldTo ? 'c.sold_to_bp_code as sold_to_bp_code' : "NULL as sold_to_bp_code"))
            ->addSelect(DB::raw('c.pillar_number as pillar'))
            ->addSelect(DB::raw('c.resolved_pillar_name as pillar_name'))
            // ->where('c.is_active', 1)
            ->when($search !== '', function ($q) use ($search, $viewHasSoldTo) {
                $like = "%{$search}%";
                $q->where(function ($query) use ($like, $viewHasSoldTo) {
                    $query->where('c.name', 'like', $like)
                        ->orWhere('c.bp_code', 'like', $like)
                        ->orWhere('c.tax_id', 'like', $like)
                        ->orWhere('c.city_municipality', 'like', $like);

                    if ($viewHasSoldTo) {
                        $query->orWhere('c.sold_to_bp_code', 'like', $like);
                    }
                });
            })
            ->when($filterPillar !== '', fn($q) => $q->where('c.pillar_number', $filterPillar))
            ->orderBy($sortColumn === 'sold_to_bp_code' && !$viewHasSoldTo ? 'c.name' : 'c.' . $sortColumn, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.maintenance.customer-list', compact('customers', 'pillars'))
            ->layout('layouts.app', ['title' => 'Customer Maintenance']);
    }

}