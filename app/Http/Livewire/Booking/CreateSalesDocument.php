<?php
namespace App\Http\Livewire\Booking;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Pillar;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\UploadBatch;

class CreateSalesDocument extends Component
{
    use WithFileUploads;

    public string $workflowMode = 'sales';
    public int    $step               = 1;
    public string $order_type         = 'XFRO';
    public string $sales_organization = '1XXX';
    public string $pillar             = '';
    public string $division           = '00';
    public string $sales_office       = '';
    public string $sales_group        = '';
    public bool   $showConditions     = false;

    // Display-only; auto-generated on save
    public string $preview_so_number  = '';
    public string $preview_do_number  = '';

    // ── Sold-To ──────────────────────────────────────────────────────────────
    public string $sold_to_search       = '';
    public array  $customerSuggestions  = [];
    public bool   $showCustSuggest      = false;
    public ?int   $customer_id          = null;
    public string $sold_to              = '';
    public string $sold_to_name         = '';

    // ── Ship-To ──────────────────────────────────────────────────────────────
    public string $ship_to_search        = '';
    public array  $shipToSuggestions     = [];
    public bool   $showShipToSuggest     = false;
    public ?int   $ship_to_customer_id   = null;
    public string $ship_to               = '';
    public string $ship_to_name          = '';
    public string $address = '';
    public string $region = '';
    public string $sold_to_region = '';
    public string $ship_to_region = '';

    public string $sold_to_address = '';
    public string $ship_to_address = '';
    public string $shipToRelation = '';

    // ── Rest of header ───────────────────────────────────────────────────────
    public string $customer_reference      = '';
    public string $customer_reference_date = '';
    public string $storage_location        = 'PW01';
    public string $notes                   = '';

    public array $items = [];
    public ?array $item_scrap_metadata  = null;
    public array $expandedScrapRows = [];
    public ?int $editingItemIndex = null;

    // Item form fields
    public string $item_material_search  = '';
    public array  $materialSuggestions   = [];
    public bool   $showMatSuggest        = false;
    public string $item_material_code    = '';
    public string $item_description      = '';
    public string $item_qty              = '1';
    public string $item_uom              = 'PC';
    public string $item_storage_loc      = '';

    public float  $item_cbk_list_price   = 0;
    public string $item_unit_price       = '0';

    public string $item_zds1             = '0';
    public string $item_zds2             = '0';
    public string $item_zds3             = '0';
    public string $item_zlpm             = '0';

    public float  $item_net_price        = 0;
    public float  $item_total_preview    = 0;
    public ?array $item_discount_record  = null;
    public bool   $item_has_price_maintenance = false;

    public bool   $showConfirmCreate     = false;
    public ?int   $createdBookingId      = null;
    public ?int   $createdPoaId          = null;
    public string $createdSoNumber       = '';
    public string $createdDoNumber       = '';
    public bool   $created               = false;

    public array $availablePillars = [];

    // ── SAP Scrap Upload ─────────────────────────────────────────────────────
    /** @var \Livewire\TemporaryUploadedFile|null */
    public $scrapFile = null;
    public array $scrapUploadSummary = [];
    public bool  $isProcessingScrap  = false;
    public ?int $scrapUploadBatchId = null;

    public string $originalDocumentNo = '';
    public ?array $originalBookingSummary = null;
    public bool $originalLookupLoaded = false;
    public array $replacementOriginalItems = [];
    public int $replacementItemsPage = 1;
    public string $replacementChargingDepartmentId = '';
    public string $replacementPullOutReasonId = '';
    public string $replacementNotes = '';

    // =========================================================================
    // Lifecycle
    // =========================================================================

    protected function headerRules(): array
    {
        $allowedOrderTypes = $this->workflowMode === 'replacement'
            ? 'ZSER'
            : 'XFRO,XFRR,XFRW,ZCRE';

        return [
            'order_type'              => 'required|in:' . $allowedOrderTypes,
            'sales_organization'      => 'required|string|max:10',
            'pillar'                  => 'required|string',
            'division'                => 'nullable|string|max:10',
            'sold_to'                 => 'required|string|max:50',
            'customer_reference_date' => 'nullable|date',
            'storage_location'        => 'required|string|max:20',
        ];
    }

    public function mount(): void
    {
        $this->loadPillars();
        $this->generatePreviewNumbers();
        $this->showConditions = false;
    }

    public function loadPillars(): void
    {
        $this->availablePillars = Pillar::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->get()
            ->map(fn($p) => [
                'number' => $p->pillar_number,
                'name'   => $p->pillar_name,
                'key'    => $p->pillar_key,
            ])
            ->toArray();
    }

    // =========================================================================
    // Replacement
    // =========================================================================

    public function loadOriginalOrderForReplacement(): void
    {
        $this->originalLookupLoaded = false;
        $this->resetErrorBag('originalDocumentNo');
        $this->scrapFile = null;
        $this->scrapUploadSummary = [];
        $this->scrapUploadBatchId = null;

        $docNo = trim($this->originalDocumentNo);

        if ($docNo === '') {
            $this->originalBookingSummary = null;
            $this->replacementOriginalItems = [];
            $this->items = [];
            $this->addError('originalDocumentNo', 'Enter the SO or DO number of the order to replace.');
            return;
        }

        $booking = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_customers as sold', 'sold.id', '=', 'b.customer_id')
            ->leftJoin('tbl_customers as ship', 'ship.id', '=', 'b.ship_to_customer_id')
            ->leftJoin('tbl_pillars as p', 'p.id', '=', 'b.pillar_id')
            ->where(function ($q) use ($docNo) {
                $q->where('b.so_number', $docNo)
                    ->orWhere('b.do_number', $docNo);
            })
            ->select(
                'b.*',
                'sold.bp_code as sold_to_bp_code',
                'sold.name as sold_name',
                'sold.address as sold_address',
                'sold.region as sold_region',
                'ship.bp_code as ship_bp_code',
                'ship.name as ship_name',
                'ship.address as ship_address',
                'ship.region as ship_region',
                'p.pillar_number',
                'p.pillar_name'
            )
            ->first();

        if (!$booking) {
            $this->originalBookingSummary = null;
            $this->originalLookupLoaded = false;
            $this->replacementOriginalItems = [];
            $this->items = [];
            $this->addError('originalDocumentNo', 'No order found with that SO or DO number.');
            return;
        }

        $originalItems = DB::table('tbl_booking_items as bi')
            ->join('tbl_products as pr', 'pr.id', '=', 'bi.product_id')
            ->where('bi.booking_id', $booking->id)
            ->orderBy('bi.item_number')
            ->get([
                'bi.id as booking_item_id',
                'bi.item_number',
                'bi.product_id',
                'bi.quantity',
                'bi.storage_location',
                'pr.material_code',
                'pr.material_description',
                'pr.unit_of_measure',
            ]);

        if ($originalItems->isEmpty()) {
            $this->originalBookingSummary = null;
            $this->originalLookupLoaded = false;
            $this->replacementOriginalItems = [];
            $this->items = [];
            $this->addError('originalDocumentNo', 'The order has no items to replace.');
            return;
        }

        $this->customer_id = $booking->customer_id;
        $this->ship_to_customer_id = $booking->ship_to_customer_id ?: $booking->customer_id;

        $this->sold_to = (string) $booking->sold_to_bp_code;
        $this->sold_to_name = (string) $booking->sold_name;
        $this->sold_to_search = (string) $booking->sold_name;

        $this->ship_to = (string) ($booking->ship_bp_code ?: $booking->sold_to_bp_code);
        $this->ship_to_name = (string) ($booking->ship_name ?: $booking->sold_name);
        $this->ship_to_search = (string) ($booking->ship_name ?: $booking->sold_name);
        $this->ship_to_address = (string) ($booking->ship_address ?: $booking->sold_address ?: '');
        $this->ship_to_region = (string) ($booking->ship_region ?: $booking->sold_region ?: '');
        $this->shipToRelation = $booking->ship_bp_code ? 'linked' : 'same';

        $this->pillar = (string) $booking->pillar_number;
        $this->sales_organization = (string) $booking->sales_organization;
        $this->division = (string) ($booking->division ?: '00');
        $this->sales_office = (string) ($booking->sales_office ?: '');
        $this->sales_group = (string) ($booking->sales_group ?: '');
        $this->storage_location = (string) ($booking->storage_location ?: $this->storage_location);

        $this->originalBookingSummary = [
            'id' => $booking->id,
            'so_number' => $booking->so_number,
            'do_number' => $booking->do_number,
            'customer' => $booking->sold_name,
            'pillar' => $booking->pillar_name,
            'item_count' => $originalItems->count(),
        ];

        $this->replacementOriginalItems = $originalItems->map(function ($item) {
            return [
                'booking_item_id' => (int) $item->booking_item_id,
                'item_number' => $item->item_number,
                'product_id' => $item->product_id,
                'material_code' => $item->material_code,
                'material_description' => $item->material_description,
                'unit_of_measure' => $item->unit_of_measure,
                'original_quantity' => (float) $item->quantity,
                'storage_location' => $item->storage_location ?: $this->storage_location,
            ];
        })->toArray();

        $this->items = $originalItems->map(function ($item) {
            return [
                'booking_item_id' => (int) $item->booking_item_id,
                'item_number' => $item->item_number,
                'product_id' => $item->product_id,
                'material_code' => $item->material_code,
                'material_description' => $item->material_description,
                'unit_of_measure' => $item->unit_of_measure,
                'original_quantity' => (float) $item->quantity,
                'quantity' => 0,
                'selected' => false,
                'scrap_available_quantity' => 0,
                'unit_price' => 0,
                'zds1' => 0,
                'zds2' => 0,
                'zds3' => 0,
                'zlpm' => 0,
                'net_price' => 0,
                'total_amount' => 0,
                'storage_location' => $item->storage_location ?: $this->storage_location,
                'source' => 'replacement',
                'remarks' => '',
            ];
        })->toArray();

        $this->replacementItemsPage = 1;

        $this->originalLookupLoaded = true;

        session()->flash('success', 'Original order loaded. Select items and enter replacement quantities.');
    }

    public function getReplacementLockedProperty(): bool
    {
        return $this->order_type === 'ZSER';
    }

    public function updatedOriginalDocumentNo(): void
    {
        $this->originalLookupLoaded = false;
        $this->originalBookingSummary = null;
        $this->scrapFile = null;
        $this->scrapUploadSummary = [];
        $this->scrapUploadBatchId = null;

        if (trim($this->originalDocumentNo) === '') {
            $this->items = [];
        }
    }

    public function updatedOrderType(): void
    {
        $this->originalLookupLoaded = false;
        $this->originalBookingSummary = null;
        $this->replacementOriginalItems = [];
        $this->replacementItemsPage = 1;

        if ($this->order_type !== 'ZSER') {
            $this->originalDocumentNo = '';
        }
    }

    public function getReplacementPaginationProperty(): array
    {
        $perPage = 10;
        $total = count($this->items);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $current = min(max(1, $this->replacementItemsPage), $lastPage);
        $this->replacementItemsPage = $current;

        return [
            'per_page' => $perPage,
            'total' => $total,
            'current' => $current,
            'last' => $lastPage,
            'first_item' => $total ? (($current - 1) * $perPage) + 1 : 0,
            'last_item' => min($current * $perPage, $total),
            'start' => max(1, $current - 2),
            'end' => min($lastPage, $current + 2),
        ];
    }

    public function getReplacementPagedItemsProperty(): array
    {
        $pagination = $this->replacementPagination;

        return array_slice(
            $this->items,
            ($pagination['current'] - 1) * $pagination['per_page'],
            $pagination['per_page'],
            true
        );
    }

    private function findReplacementOriginalItem(string $materialCode): ?array
    {
        foreach ($this->replacementOriginalItems as $item) {
            if ((string) $item['material_code'] === $materialCode) {
                return $item;
            }
        }

        return null;
    }

    public function toggleReplacementItem(int $index): void
    {
        if (!isset($this->items[$index])) {
            return;
        }

        $selected = !((bool) ($this->items[$index]['selected'] ?? false));
        $this->items[$index]['selected'] = $selected;

        if (!$selected) {
            $this->items[$index]['quantity'] = 0;
            return;
        }

        if ((float) ($this->items[$index]['quantity'] ?? 0) <= 0) {
            $available = (float) ($this->items[$index]['scrap_available_quantity'] ?? 0);
            $original = (float) ($this->items[$index]['original_quantity'] ?? 0);
            $this->items[$index]['quantity'] = min(1, $available > 0 ? $available : $original);
        }
    }

    private function customerHasColumn(string $column): bool
    {
        return Cache::remember(
            'schema.tbl_customers.' . $column,
            86400,
            fn() => Schema::hasColumn('tbl_customers', $column)
        );
    }

    public function gotoReplacementItemsPage(int $page): void
    {
        $this->replacementItemsPage = min(max(1, $page), $this->replacementPagination['last']);
    }

    public function previousReplacementItemsPage(): void
    {
        $this->gotoReplacementItemsPage($this->replacementItemsPage - 1);
    }

    public function nextReplacementItemsPage(): void
    {
        $this->gotoReplacementItemsPage($this->replacementItemsPage + 1);
    }

    public function proceedToReplacementReview(): void
    {
        $this->resetErrorBag();

        if (empty($this->items)) {
            $this->addError('items', 'Please add at least one replacement item.');
            return;
        }

        $selectedItems = collect($this->items)->filter(fn ($item) =>
            (bool) ($item['selected'] ?? false) && (float) ($item['quantity'] ?? 0) > 0
        );

        if ($selectedItems->isEmpty()) {
            $this->addError('items', 'Select at least one item and enter its replacement quantity.');
            return;
        }

        if (empty($this->scrapUploadSummary)) {
            $this->addError('scrapFile', 'Process the SAP scrap file before creating the replacement document.');
            return;
        }

        $aboveOriginalQuantity = $selectedItems->first(fn ($item) =>
            (float) ($item['quantity'] ?? 0) > (float) ($item['original_quantity'] ?? 0)
        );

        if ($aboveOriginalQuantity) {
            $this->addError('items', "Requested quantity for {$aboveOriginalQuantity['material_code']} exceeds the original order quantity.");
            return;
        }

        $insufficient = $selectedItems->first(fn ($item) =>
            (float) ($item['quantity'] ?? 0) > (float) ($item['scrap_available_quantity'] ?? 0)
        );

        if ($insufficient) {
            $this->addError('items', "Requested quantity for {$insufficient['material_code']} exceeds the SAP scrap quantity.");
            return;
        }

        $this->step = 3;
    }

    public function backToReplacementItems(): void
    {
        $this->step = 2;
    }

    private function replacementDetailRules(): array
    {
        return [
            'replacementChargingDepartmentId' => 'required|integer|exists:tbl_charging_department,id',
            'replacementPullOutReasonId' => 'required|integer|exists:tbl_pull_out_reasons,id',
            'replacementNotes' => 'nullable|string|max:2000',
        ];
    }

    // =========================================================================
    // Sold-To autocomplete
    // =========================================================================

    public function updatedSoldToSearch(): void
    {
        $q = trim($this->sold_to_search);

        if (strlen($q) < 1) {
            $this->customerSuggestions = [];
            $this->showCustSuggest     = false;
            return;
        }

        $this->customerSuggestions = Customer::query()
            ->where('tbl_customers.is_active', true)
            ->where('tbl_customers.acct_group', 'Sold-to Party')
            ->leftJoin('tbl_pillars as p', 'p.id', '=', 'tbl_customers.pillar_id')
            ->where(function ($query) use ($q) {
                $query->where('tbl_customers.name', 'like', "%{$q}%")
                    ->orWhereRaw('CAST(tbl_customers.bp_code AS CHAR) LIKE ?', ["%{$q}%"]);
            })
            ->select(
                'tbl_customers.id',
                'tbl_customers.bp_code',
                'tbl_customers.name',
                'tbl_customers.city_municipality',
                'tbl_customers.address',
                'tbl_customers.pillar_id',
                'p.pillar_number',
                'p.pillar_name'
            )
            ->limit(8)
            ->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'bp_code' => $c->bp_code,
                'name' => $c->name,
                'city' => $c->city_municipality,
                'pillar' => $c->pillar_number,
                'pillar_name' => $c->pillar_name,
            ])
            ->toArray();

        $this->showCustSuggest = !empty($this->customerSuggestions);
    }

    private function formatCustomerAddress(Customer $customer): string
    {
        return collect([
            $customer->getAttribute('address'),
            $customer->getAttribute('street'),
            $customer->getAttribute('street_2'),
            $customer->getAttribute('barangay'),
            $customer->getAttribute('city_municipality'),
            $customer->getAttribute('province'),
            $customer->getAttribute('region'),
            $customer->getAttribute('postal_code'),
        ])
            ->filter(fn($value) => filled($value))
            ->unique()
            ->implode(', ');
    }

    private function getCustomerRegion(Customer $customer): string
    {
        return (string) (
            $customer->getAttribute('region')
            ?: $customer->getAttribute('sold_to_region')
            ?: $customer->getAttribute('ship_to_region')
            ?: ''
        );
    }

    private function cleanPercent($value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        $number = (float) $value;
        if (abs($number - round($number)) < 0.00001) {
            return (string) (int) round($number);
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }

    private function findLinkedShipTo(Customer $soldTo): ?Customer
    {
        return Customer::query()
            ->where('is_active', true)
            ->where('acct_group', 'Ship-to Party')
            ->where(function ($query) use ($soldTo) {
                if ($this->customerHasColumn('sold_to_customer_id')) {
                    $query->orWhere('sold_to_customer_id', $soldTo->id);
                }

                if ($this->customerHasColumn('sold_to_bp_code')) {
                    $query->orWhere('sold_to_bp_code', $soldTo->bp_code);
                }

                $query->orWhere('bp_code', $soldTo->bp_code);
            })
            ->orderByRaw('CASE WHEN bp_code = ? THEN 0 ELSE 1 END', [$soldTo->bp_code])
            ->orderBy('bp_code')
            ->first();
    }

    public function selectCustomer(int $id): void
    {
        $c = Customer::find($id);

        if (!$c) {
            return;
        }

        $this->customer_id    = $c->id;
        $this->sold_to        = (string) $c->bp_code;
        $this->sold_to_name   = $c->name;
        $this->sold_to_search = "{$c->name} ({$c->bp_code})";
        $this->pillar = (string) Pillar::where('id', $c->pillar_id)->value('pillar_number');
        $this->sold_to_address = $this->formatCustomerAddress($c);
        $this->sold_to_region  = $this->getCustomerRegion($c);
        $this->resetErrorBag('sold_to');

        $this->showCustSuggest    = false;
        $this->customerSuggestions = [];

        $shipTo = $this->findLinkedShipTo($c);

        if ($shipTo) {
            $this->ship_to_customer_id = $shipTo->id;
            $this->ship_to             = (string) $shipTo->bp_code;
            $this->ship_to_name        = $shipTo->name;
            $this->ship_to_search      = "{$shipTo->name} ({$shipTo->bp_code})";
            $this->ship_to_address     = $this->formatCustomerAddress($shipTo);
            $this->ship_to_region      = $this->getCustomerRegion($shipTo);
            $this->shipToRelation      = ((string) $shipTo->bp_code === (string) $c->bp_code) ? 'same' : 'linked';
        } else {
            $this->ship_to_customer_id = $c->id;
            $this->ship_to             = (string) $c->bp_code;
            $this->ship_to_name        = $c->name;
            $this->ship_to_search      = "{$c->name} ({$c->bp_code})";
            $this->ship_to_address     = $this->sold_to_address;
            $this->ship_to_region      = $this->sold_to_region;
            $this->shipToRelation      = 'same';
        }

        $this->showShipToSuggest  = false;
        $this->shipToSuggestions  = [];
    }

    // =========================================================================
    // Ship-To autocomplete
    // =========================================================================

    public function updatedShipToSearch(): void
    {
        $q = trim($this->ship_to_search);

        if (strlen($q) < 1) {
            $this->shipToSuggestions  = [];
            $this->showShipToSuggest  = false;
            return;
        }

        $soldToCustomerId = $this->customer_id ?: null;
        $soldToBpCode = $this->sold_to ?: null;

        $this->shipToSuggestions = Customer::query()
            ->where('is_active', true)
            ->where('acct_group', 'Ship-to Party')
            ->when($soldToCustomerId || $soldToBpCode, function ($query) use ($soldToCustomerId, $soldToBpCode) {
                $query->where(function ($q) use ($soldToCustomerId, $soldToBpCode) {
                    if ($soldToCustomerId && $this->customerHasColumn('sold_to_customer_id')) {
                        $q->orWhere('sold_to_customer_id', $soldToCustomerId);
                    }

                    if ($soldToBpCode && $this->customerHasColumn('sold_to_bp_code')) {
                        $q->orWhere('sold_to_bp_code', $soldToBpCode);
                    }

                    if ($soldToBpCode) {
                        $q->orWhere('bp_code', $soldToBpCode);
                    }
                });
            })
            ->where(fn($query) => $query
                ->where('name', 'like', "%{$q}%")
                ->orWhereRaw('CAST(bp_code AS CHAR) LIKE ?', ["%{$q}%"]))
            ->select('id', 'bp_code', 'name', 'address')
            ->limit(8)
            ->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'bp_code' => $c->bp_code,
                'name' => $c->name,
                'address' => $c->address ?? '—',
            ])
            ->toArray();

        $this->showShipToSuggest = !empty($this->shipToSuggestions);
    }

    public function selectShipTo(int $id): void
    {
        $c = Customer::find($id);

        if (!$c) {
            return;
        }

        $this->ship_to_customer_id = $c->id;
        $this->ship_to             = (string) $c->bp_code;
        $this->ship_to_name        = $c->name;
        $this->ship_to_search      = "{$c->name} ({$c->bp_code})";
        $this->ship_to_address     = $this->formatCustomerAddress($c);
        $this->ship_to_region      = $this->getCustomerRegion($c);
        $this->resetErrorBag('ship_to');

        $this->showShipToSuggest  = false;
        $this->shipToSuggestions  = [];

        $linkedById = $this->customer_id
            && $this->customerHasColumn('sold_to_customer_id')
            && (int) ($c->sold_to_customer_id ?? 0) === (int) $this->customer_id;

        $linkedByBpCode = $this->sold_to
            && $this->customerHasColumn('sold_to_bp_code')
            && (string) ($c->sold_to_bp_code ?? '') === (string) $this->sold_to;

        if ($this->sold_to && (string) $c->bp_code === (string) $this->sold_to) {
            $this->shipToRelation = 'same';
        } elseif ($linkedById || $linkedByBpCode) {
            $this->shipToRelation = 'linked';
        } else {
            $this->shipToRelation = 'different';
        }
    }

    // =========================================================================
    // Material autocomplete
    // =========================================================================

    public function updatedItemMaterialSearch(): void
    {
        $q = trim($this->item_material_search);

        if (strlen($q) < 1) {
            $this->materialSuggestions = [];
            $this->showMatSuggest      = false;
            return;
        }

        $this->materialSuggestions = Product::where('is_active', true)
            ->where(fn($query) => $query
                ->where('material_code', 'like', "%{$q}%")
                ->orWhere('material_description', 'like', "%{$q}%"))
            ->select('id', 'material_code', 'material_description', 'unit_of_measure', 'brand')
            ->limit(10)
            ->get()
            ->map(fn($p) => [
                'id'           => $p->id,
                'material_code'=> $p->material_code,
                'description'  => $p->material_description,
                'brand'        => $p->brand ?? '',
                'uom'          => $p->unit_of_measure,
            ])
            ->toArray();

        $this->showMatSuggest = !empty($this->materialSuggestions);
    }

    // =========================================================================
    // Discount / price helpers
    // =========================================================================

    private function getCurrentPillarModel(): ?Pillar
    {
        return filled($this->pillar)
            ? Pillar::where('pillar_number', (string) $this->pillar)
                ->where('is_active', true)
                ->first()
            : null;
    }

    private function getActivePriceForProductAndPillar(int $productId, ?int $pillarId = null): ?ProductPrice
    {
        $pillarId ??= $this->getCurrentPillarModel()?->id;

        if (!$pillarId) {
            return null;
        }

        return ProductPrice::where('product_id', $productId)
            ->where('pillar_id', $pillarId)
            ->where('is_active', true)
            ->latest('effective_from')
            ->first();
    }

    private function getActiveDiscountForProductAndPillar(int $productId, ?int $pillarId = null): ?Discount
    {
        $pillarId ??= $this->getCurrentPillarModel()?->id;

        if (!$pillarId) {
            return null;
        }

        return Discount::where('product_id', $productId)
            ->where('pillar_id', $pillarId)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('valid_from')->orWhereDate('valid_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('valid_to')->orWhereDate('valid_to', '>=', now());
            })
            ->latest('valid_from')
            ->first();
    }

    public function selectMaterial(string $materialCode): void
    {
        $product = Product::where('material_code', $materialCode)
            ->where('is_active', true)
            ->first();

        if (!$product) {
            return;
        }

        $pillarModel = $this->getCurrentPillarModel();
        $price = $pillarModel ? $this->getActivePriceForProductAndPillar($product->id, $pillarModel->id) : null;
        $discount = $pillarModel ? $this->getActiveDiscountForProductAndPillar($product->id, $pillarModel->id) : null;

        $this->item_material_code   = $product->material_code;
        $this->item_description     = $product->material_description;
        $this->item_uom             = $product->unit_of_measure;
        $this->item_material_search = $product->material_code . ' – ' . $product->material_description;
        $this->showMatSuggest       = false;
        $this->materialSuggestions  = [];

        $this->item_has_price_maintenance = (bool) $price;
        $listPrice = $price ? (float) $price->unit_price : 0;

        $this->item_cbk_list_price = $listPrice;
        $this->item_unit_price     = number_format($listPrice, 2, '.', '');

        $this->item_discount_record = $discount
            ? [
                'id'            => $discount->id,
                'source'        => 'maintenance',
                'max_value_pct' => (float) ($discount->max_value_pct ?? 0),
                'zslp'          => (float) ($discount->zslp ?? $listPrice),
                'pillar_name'   => $pillarModel?->pillar_name,
            ]
            : null;

        $this->item_zds1 = $price && $price->discount_zds1_max !== null
            ? $this->cleanPercent($price->discount_zds1_max)
            : '0';
        $this->item_zds2 = $price && $price->discount_zds2_max !== null
            ? $this->cleanPercent($price->discount_zds2_max)
            : '0';
        $this->item_zds3 = $price && $price->discount_zds3_max !== null
            ? $this->cleanPercent($price->discount_zds3_max)
            : '0';
        $this->item_zlpm = '0';

        $this->showConditions = true;
        $this->recalc();
    }

    public function toggleConditions(): void
    {
        $this->showConditions = !$this->showConditions;
    }

    public function updatedItemUnitPrice(): void { $this->recalc(); }
    public function updatedItemZds1():      void { $this->recalc(); }
    public function updatedItemZds2():      void { $this->recalc(); }
    public function updatedItemZds3():      void { $this->recalc(); }
    public function updatedItemZlpm():      void { $this->recalc(); }
    public function updatedItemQty():       void { $this->recalc(); }

    private function recalc(): void
    {
        $price       = (float) $this->item_unit_price;
        $zds1        = min(100, max(0, (float) $this->item_zds1));
        $zds2        = min(100, max(0, (float) $this->item_zds2));
        $zds3        = min(100, max(0, (float) $this->item_zds3));
        $zlpmPerUnit = max(0, (float) $this->item_zlpm);
        $qty         = max(0, (float) $this->item_qty);

        $result = DB::selectOne(
            'SELECT fn_net_price(?,?,?,?) AS net_price,
                    fn_booking_item_total(?,?,?,?,?,?) AS total_amount',
            [$price, $zds1, $zds2, $zds3, $qty, $price, $zds1, $zds2, $zds3, $zlpmPerUnit]
        );

        $this->item_net_price     = (float) ($result->net_price ?? 0);
        $this->item_total_preview = (float) ($result->total_amount ?? 0);
    }

    private function getCombinedDiscountPct(float $zds1, float $zds2, float $zds3): float
    {
        try {
            $result = DB::selectOne('SELECT fn_combined_disc_pct(?, ?, ?) as combined', [
                $zds1, $zds2, $zds3,
            ]);
            return (float) ($result->combined ?? 0);
        } catch (\Exception $e) {
            $factor = (1 - $zds1 / 100) * (1 - $zds2 / 100) * (1 - $zds3 / 100);
            return round((1 - $factor) * 100, 4);
        }
    }

    private function getPillarKey(int $pillarNumber): string
    {
        try {
            $result = DB::selectOne('SELECT fn_pillar_key(?) as pillar_key', [$pillarNumber]);
            return $result->pillar_key ?? 'gentrade_20';
        } catch (\Exception $e) {
            $map = ['10' => 'new_market_10', '20' => 'gentrade_20', '70' => 'new_market_70'];
            return $map[(string) $pillarNumber] ?? 'gentrade_20';
        }
    }

    // =========================================================================
    // Step navigation
    // =========================================================================

    public function proceedToItems(): void
    {
        $this->validate($this->headerRules());

        if($this->order_type === 'ZSER') {
            if (!$this->originalBookingSummary) {
                $this->addError('originalDocumentNo', 'Load the original SO/DO before continuing.');
                return;
            }

            if (empty($this->items)) {
                $this->addError('originalDocumentNo', 'The original order has no items to replace.');
                return;
            }
        }
        $this->generatePreviewNumbers();
        $this->step = 2;
    }

    public function backToHeader(): void
    {
        $this->step = 1;
    }

    // =========================================================================
    // Item management
    // =========================================================================

    private function buildLineItem(
        Product $product,
        float $qty,
        float $unitPrice,
        float $zds1,
        float $zds2,
        float $zds3,
        float $zlpmPerUnit,
        ?array $discountRecord,
        ?string $storageLocation,
        ?float $cbkListPrice = null,
        ?array $scrapMetadata = null
    ): array {
        $zds1 = min(100, max(0, $zds1));
        $zds2 = min(100, max(0, $zds2));
        $zds3 = min(100, max(0, $zds3));
        $zlpmPerUnit = max(0, $zlpmPerUnit);

        $subtotal  = $unitPrice * $qty;
        $afterZds1 = $subtotal * (1 - $zds1 / 100);
        $afterZds2 = $afterZds1 * (1 - $zds2 / 100);
        $afterZds3 = $afterZds2 * (1 - $zds3 / 100);
        $zlpmTotal = $zlpmPerUnit * $qty;

        $result = DB::selectOne(
            'SELECT fn_net_price(?,?,?,?) AS net_price,
                    fn_booking_item_total(?,?,?,?,?,?) AS total_amount',
            [$unitPrice, $zds1, $zds2, $zds3, $qty, $unitPrice, $zds1, $zds2, $zds3, $zlpmPerUnit]
        );

        $combinedDiscPct = $this->getCombinedDiscountPct($zds1, $zds2, $zds3);

        return [
            'item_number'          => str_pad((count($this->items) + 1) * 10, 6, '0', STR_PAD_LEFT),
            'product_id'           => $product->id,
            'material_code'        => $product->material_code,
            'material_description' => $product->material_description,
            'brand'                => $product->brand,
            'unit_of_measure'      => $product->unit_of_measure,
            'quantity'             => $qty,
            'cbk_list_price'       => $cbkListPrice ?? $unitPrice,
            'unit_price'           => $unitPrice,
            'zds1'                 => $zds1,
            'zds2'                 => $zds2,
            'zds3'                 => $zds3,
            'zlpm'                 => $zlpmPerUnit,
            'zlpm_total'           => $zlpmTotal,
            'combined_disc_pct'    => $combinedDiscPct,
            'net_price'            => (float) ($result->net_price ?? 0),
            'tax_amount'           => 0,
            'total_amount'         => (float) ($result->total_amount ?? 0),
            'storage_location'     => $storageLocation ?: $this->storage_location,
            'discount_record'      => $discountRecord,
            'discount_amount_1'    => $subtotal - $afterZds1,
            'discount_amount_2'    => $afterZds1 - $afterZds2,
            'discount_amount_3'    => $afterZds2 - $afterZds3,
            'zlpm_amount'          => $zlpmTotal,
            'source'               => $discountRecord['source'] ?? 'manual',
            'scrap_metadata'       => $scrapMetadata,
        ];
    }

    public function addItem(): void
    {
        $this->validate([
            'item_material_code' => 'required|string|max:50|exists:tbl_products,material_code',
            'item_qty'           => 'required|numeric|min:0.001',
            'item_unit_price'    => 'required|numeric|min:0',
        ]);

        $this->recalc();

        $product = Product::where('material_code', $this->item_material_code)->firstOrFail();

        $this->items[] = $this->buildLineItem(
            product: $product,
            qty: (float) $this->item_qty,
            unitPrice: (float) $this->item_unit_price,
            zds1: (float) $this->item_zds1,
            zds2: (float) $this->item_zds2,
            zds3: (float) $this->item_zds3,
            zlpmPerUnit: (float) $this->item_zlpm,
            discountRecord: $this->item_discount_record,
            storageLocation: $this->item_storage_loc ?: $this->storage_location,
            cbkListPrice: $this->item_cbk_list_price,
            scrapMetadata: $this->item_scrap_metadata
        );

        $this->resetItemForm();
    }

    public function selectItemForEdit(int $index): void
    {
        if (!isset($this->items[$index])) {
            return;
        }

        $item = $this->items[$index];
        $this->editingItemIndex = $index;

        $this->item_material_code   = $item['material_code'];
        $this->item_description     = $item['material_description'];
        $this->item_uom             = $item['unit_of_measure'];
        $this->item_material_search = $item['material_code'] . ' – ' . $item['material_description'];
        $this->item_qty             = (string) $item['quantity'];
        $this->item_storage_loc     = $item['storage_location'] ?? '';
        $this->item_cbk_list_price  = (float) ($item['cbk_list_price'] ?? $item['unit_price']);
        $this->item_unit_price      = (string) $item['unit_price'];
        $this->item_zds1            = $this->cleanPercent($item['zds1'] ?? 0);
        $this->item_zds2            = $this->cleanPercent($item['zds2'] ?? 0);
        $this->item_zds3            = $this->cleanPercent($item['zds3'] ?? 0);
        $this->item_zlpm            = (string) ($item['zlpm'] ?? 0);
        $this->item_discount_record = $item['discount_record'] ?? null;
        $this->item_has_price_maintenance = ($item['source'] ?? 'manual') === 'maintenance';
        $this->item_scrap_metadata  = $item['scrap_metadata'] ?? null;
        $this->showMatSuggest      = false;
        $this->materialSuggestions = [];
        $this->showConditions      = true;

        $this->recalc();
    }

    public function cancelItemEdit(): void
    {
        $this->editingItemIndex = null;
        $this->resetItemForm();
    }

    public function applyItemChanges(): void
    {
        if ($this->editingItemIndex === null || !isset($this->items[$this->editingItemIndex])) {
            $this->cancelItemEdit();
            return;
        }

        $this->validate([
            'item_qty'        => 'required|numeric|min:0.001',
            'item_unit_price' => 'required|numeric|min:0',
        ]);

        $this->recalc();

        $product = Product::where('material_code', $this->item_material_code)->firstOrFail();

        $originalItemNumber = $this->items[$this->editingItemIndex]['item_number'];

        $updatedItem = $this->buildLineItem(
            product: $product,
            qty: (float) $this->item_qty,
            unitPrice: (float) $this->item_unit_price,
            zds1: (float) $this->item_zds1,
            zds2: (float) $this->item_zds2,
            zds3: (float) $this->item_zds3,
            zlpmPerUnit: (float) $this->item_zlpm,
            discountRecord: $this->item_discount_record,
            storageLocation: $this->item_storage_loc ?: $this->storage_location,
            cbkListPrice: $this->item_cbk_list_price,
            scrapMetadata: $this->item_scrap_metadata
        );

        $updatedItem['item_number'] = $originalItemNumber;

        $this->items[$this->editingItemIndex] = $updatedItem;

        $this->cancelItemEdit();
    }

    public function saveItem(): void
    {
        if ($this->editingItemIndex !== null) {
            $this->applyItemChanges();
        } else {
            $this->addItem();
        }
    }

    public function removeItem(int $index): void
    {
        if ($this->editingItemIndex === $index) {
            $this->cancelItemEdit();
        } elseif ($this->editingItemIndex !== null && $index < $this->editingItemIndex) {
            $this->editingItemIndex--;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);

        $this->expandedScrapRows = collect($this->expandedScrapRows)
            ->reject(fn($i) => $i === $index)
            ->map(fn($i) => $i > $index ? $i - 1 : $i)
            ->values()
            ->toArray();
    }

    public function toggleScrapDetails(int $index): void
    {
        if (in_array($index, $this->expandedScrapRows, true)) {
            $this->expandedScrapRows = array_values(array_diff($this->expandedScrapRows, [$index]));
        } else {
            $this->expandedScrapRows[] = $index;
        }
    }

    // =========================================================================
    // SAP Scrap upload (MB51-style export)
    // =========================================================================

    private function scrapColumnAliases(): array
    {
        return [
            'material' => ['material', 'material code', 'matnr', 'item code'],
            'qty'      => ['qty in unit of entry', 'quantity', 'qty', 'quantity in unit of entry'],
            'amount'   => ['amt in loc cur', 'amount in loc cur', 'amt.in loc.cur.', 'amount in local currency', 'amount'],
            'uom'      => ['base unit of measure', 'uom', 'unit of measure', 'unit'],
            'storage'  => ['storage location', 'sloc', 'storage loc'],
            'reference'=> ['reference', 'material document', 'document header text'],
        ];
    }

    private function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        return preg_replace('/[^a-z0-9 ]/', '', $header);
    }

    private function normalizeScrapCellValue($value)
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y') === '1899'
                ? $value->format('H:i:s')
                : $value->format('Y-m-d H:i:s');
        }
        return $value;
    }

    private function readScrapRows(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = $sheet->toArray(null, true, true, false);

        if (empty($rows)) {
            return [];
        }

        $originalHeaders = $rows[0];
        $headerRow = array_map(fn($h) => $this->normalizeHeader((string) $h), array_shift($rows));
        $aliases   = $this->scrapColumnAliases();

        $colIndex = [];
        foreach ($aliases as $field => $candidates) {
            foreach ($headerRow as $idx => $header) {
                if (in_array($header, $candidates, true)) {
                    $colIndex[$field] = $idx;
                    break;
                }
            }
        }

        $parsed = [];
        foreach ($rows as $rowIndex => $row) {
            if (!array_filter($row, fn($v) => $v !== null && $v !== '')) {
                continue;
            }

            $rawRow = [];
            foreach ($originalHeaders as $idx => $header) {
                $header = trim((string) $header);
                if ($header === '') {
                    continue;
                }
                $rawRow[$header] = isset($row[$idx]) 
                    ? $this->normalizeScrapCellValue($row[$idx]) 
                    : null;
            }

            $parsed[] = [
                'material' => isset($colIndex['material']) ? trim((string) ($row[$colIndex['material']] ?? '')) : '',
                'qty'      => isset($colIndex['qty']) ? (float) ($row[$colIndex['qty']] ?? 0) : 0,
                'amount'   => isset($colIndex['amount']) ? (float) ($row[$colIndex['amount']] ?? 0) : 0,
                'uom'      => isset($colIndex['uom']) ? trim((string) ($row[$colIndex['uom']] ?? '')) : '',
                'storage'  => isset($colIndex['storage']) ? trim((string) ($row[$colIndex['storage']] ?? '')) : '',
                'raw'      => $rawRow,
            ];
        }

        return $parsed;
    }

    public function processScrapFile(): void
    {
        $this->resetErrorBag('scrapFile');
        $this->scrapUploadSummary = [];

        $this->validate([
            'scrapFile' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
        ]);

        $uploadBatch = UploadBatch::create([
            'filename'          => basename($this->scrapFile->getRealPath()),
            'original_filename' => $this->scrapFile->getClientOriginalName(),
            'uploaded_by'       => Auth::id(),
            'status'            => 'processing',
        ]);

        $this->scrapUploadBatchId = $uploadBatch->id;

        if (blank($this->pillar)) {
            $this->addError('scrapFile', 'Select a Pillar in Step 1 before uploading scrap so prices can be matched from maintenance.');
            return;
        }

        $this->isProcessingScrap = true;

        try {
            $rows = $this->readScrapRows($this->scrapFile->getRealPath());
        } catch (\Throwable $e) {
            $this->isProcessingScrap = false;
            $this->addError('scrapFile', 'Could not read the file. Please upload a valid CSV or XLSX export.');
            return;
        }

        if (empty($rows)) {
            $this->isProcessingScrap = false;
            $this->addError('scrapFile', 'No usable rows were found in the file.');
            return;
        }

        $pillarModel = $this->getCurrentPillarModel();
        $matched     = 0;
        $unmatched   = [];
        $skipped     = 0;

        if ($this->order_type === 'ZSER') {
            foreach ($this->items as $index => $item) {
                $this->items[$index]['scrap_available_quantity'] = 0;
            }
        }

        foreach ($rows as $row) {
            $materialCode = $row['material'];

            if ($materialCode === '') {
                $skipped++;
                continue;
            }

            $qty = abs((float) $row['qty']);

            if ($qty <= 0) {
                $skipped++;
                continue;
            }

            if ($this->order_type === 'ZSER' && !$this->findReplacementOriginalItem($materialCode)) {
                $unmatched[] = $materialCode;
                continue;
            }

            $amount = abs((float) $row['amount']);

            $product = Product::where('material_code', $materialCode)
                ->where('is_active', true)
                ->first();

            if (!$product) {
                $unmatched[] = $materialCode;
                continue;
            }

            $price    = $pillarModel ? $this->getActivePriceForProductAndPillar($product->id, $pillarModel->id) : null;
            $discount = $pillarModel ? $this->getActiveDiscountForProductAndPillar($product->id, $pillarModel->id) : null;

            $hasMaintenance = (bool) $price;

            $unitPrice = $hasMaintenance
                ? (float) $price->unit_price
                : ($qty > 0 ? round($amount / $qty, 2) : 0);

            $zds1 = $hasMaintenance && $price->discount_zds1_max !== null ? (float) $price->discount_zds1_max : 0.0;
            $zds2 = $hasMaintenance && $price->discount_zds2_max !== null ? (float) $price->discount_zds2_max : 0.0;
            $zds3 = $hasMaintenance && $price->discount_zds3_max !== null ? (float) $price->discount_zds3_max : 0.0;

            $discountRecord = $discount
                ? [
                    'id'            => $discount->id,
                    'source'        => 'maintenance',
                    'max_value_pct' => (float) ($discount->max_value_pct ?? 0),
                    'zslp'          => (float) ($discount->zslp ?? $unitPrice),
                    'pillar_name'   => $pillarModel?->pillar_name,
                ]
                : [
                    'id'            => null,
                    'source'        => $hasMaintenance ? 'maintenance' : 'scrap_file',
                    'max_value_pct' => 0,
                    'zslp'          => $unitPrice,
                    'pillar_name'   => $pillarModel?->pillar_name,
                ];

            $lineItem = $this->buildLineItem(
                product: $product,
                qty: $qty,
                unitPrice: $unitPrice,
                zds1: $zds1,
                zds2: $zds2,
                zds3: $zds3,
                zlpmPerUnit: 0.0,
                discountRecord: $discountRecord,
                storageLocation: $row['storage'] ?: $this->storage_location,
                cbkListPrice: $unitPrice,
                scrapMetadata: $row['raw'] ?? null
            );

            if ($this->order_type === 'ZSER') {
                $existingIndex = collect($this->items)->search(
                    fn ($item) => (string) ($item['material_code'] ?? '') === (string) $materialCode
                );

                if ($existingIndex !== false) {
                    $existing = $this->items[$existingIndex];
                    $requestedQuantity = (float) ($existing['quantity'] ?? 0);
                    $existingScrapQuantity = (float) ($existing['scrap_available_quantity'] ?? 0);
                    $lineItem['selected'] = (bool) ($existing['selected'] ?? false);
                    $lineItem['item_number'] = $existing['item_number'];
                    $lineItem['booking_item_id'] = $existing['booking_item_id'] ?? null;
                    $lineItem['original_quantity'] = $existing['original_quantity'] ?? null;
                    $lineItem['quantity'] = $requestedQuantity;
                    $lineItem['requested_quantity'] = $requestedQuantity > 0 ? $requestedQuantity : null;
                    $lineItem['scrap_available_quantity'] = $existingScrapQuantity + $qty;
                    $lineItem['remarks'] = $existing['remarks'] ?? '';
                    $this->items[$existingIndex] = $lineItem;
                }
            } else {
                $this->items[] = $lineItem;
            }

            $matched++;
        }

        $this->scrapUploadSummary = [
            'total_rows' => count($rows),
            'matched'    => $matched,
            'skipped'    => $skipped,
            'unmatched'  => array_values(array_unique($unmatched)),
        ];

        $uploadBatch->update([
            'total_rows'   => count($rows),
            'valid_rows'   => $matched,
            'skipped_rows' => $skipped,
            'failed_rows'  => count(array_unique($unmatched)),
            'status'       => empty($unmatched) ? 'completed' : 'completed_with_errors',
            'error_log'    => !empty($unmatched)
                ? json_encode(['unmatched_materials' => array_values(array_unique($unmatched))])
                : null,
            'processed_at' => now(),
        ]);

        $this->scrapFile        = null;
        $this->isProcessingScrap = false;
    }

    // =========================================================================
    // Document creation
    // =========================================================================

    private function validateDiscountsWithSP(): bool
    {
        if (empty($this->items)) {
            return true;
        }

        $valid = true;

        foreach ($this->items as $index => $item) {
            foreach (['zds1', 'zds2', 'zds3'] as $field) {
                $value = (float) ($item[$field] ?? 0);
                if ($value < 0 || $value > 100) {
                    $this->addError("items.{$index}.{$field}", strtoupper($field) . ' must be between 0 and 100%.');
                    $valid = false;
                }
            }
        }

        if (!$valid) {
            $this->addError('items', 'Please fix the discount errors above.');
        }

        return $valid;
    }

    private function buildDocumentNumbers(): array
    {
        $date   = now()->format('Ymd');
        $prefix = "SO{$date}";

        $latestSo = Booking::query()
            ->whereDate('created_at', today())
            ->whereNotNull('so_number')
            ->orderByDesc('so_number')
            ->value('so_number');

        $next = 1;

        if ($latestSo) {
            $lastSequence = (int) substr($latestSo, strlen($prefix));
            $next         = $lastSequence + 1;
        }

        if ($next > 999999) {
            throw new \Exception("SO/DO number limit reached for {$date}.");
        }

        $sequence = str_pad((string) $next, 6, '0', STR_PAD_LEFT);

        return [
            'so_number' => "SO{$date}{$sequence}",
            'do_number' => "DO{$date}{$sequence}",
        ];
    }

    private function buildPoaNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "POA{$date}";

        $lastNumber = DB::table('tbl_poa')
            ->where('poa_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('poa_number')
            ->value('poa_number');

        $next = $lastNumber ? ((int) substr($lastNumber, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    private function generatePreviewNumbers(): void
    {
        $numbers = $this->buildDocumentNumbers();

        $this->preview_so_number = $numbers['so_number'];
        $this->preview_do_number = $numbers['do_number'];
    }

    public function createSalesDocument(): void
    {
        abort_unless(
            $this->workflowMode === 'replacement'
                ? Auth::user()->can('manage-replacements')
                : Auth::user()->isSalesAdmin(),
            403
        );

        if (empty($this->items)) {
            $this->addError('items', 'Please add at least one item.');
            return;
        }

        if ($this->order_type === 'ZSER' && empty($this->scrapUploadSummary)) {
            $this->addError('scrapFile', 'Process the SAP scrap file before creating the replacement document.');
            return;
        }

        if ($this->order_type === 'ZSER') {
            $this->validate($this->replacementDetailRules());

            if (!$this->originalBookingSummary) {
                $this->addError('originalDocumentNo', 'Load the original SO/DO before creating the replacement document.');
                return;
            }

            $selectedItems = collect($this->items)->filter(fn ($item) =>
                (bool) ($item['selected'] ?? false) && (float) ($item['quantity'] ?? 0) > 0
            );

            if ($selectedItems->isEmpty()) {
                $this->addError('items', 'Select at least one item and enter its replacement quantity.');
                return;
            }

            $aboveOriginalQuantity = $selectedItems->first(fn ($item) =>
                (float) ($item['quantity'] ?? 0) > (float) ($item['original_quantity'] ?? 0)
            );
            if ($aboveOriginalQuantity) {
                $this->addError('items', "Requested quantity for {$aboveOriginalQuantity['material_code']} exceeds the original order quantity.");
                return;
            }

            $insufficientScrap = $selectedItems->first(fn ($item) =>
                (float) ($item['quantity'] ?? 0) > 0
                && (!isset($item['scrap_available_quantity'])
                    || (float) $item['quantity'] > (float) $item['scrap_available_quantity'])
            );
            if ($insufficientScrap) {
                $this->addError('scrapFile', "The scrap file is missing enough quantity for {$insufficientScrap['material_code']}.");
                return;
            }
        }

        if (!$this->validateDiscountsWithSP()) {
            return;
        }

        DB::transaction(function () {
            $pillarKey = $this->getPillarKey((int) $this->pillar);
            $numbers   = $this->buildDocumentNumbers();
            $soNumber  = $numbers['so_number'];
            $doNumber  = $numbers['do_number'];

            $booking = Booking::create([
                'so_number'               => $soNumber,
                'do_number'               => $doNumber,
                'sales_organization'      => $this->sales_organization,
                'pillar_id'               => Pillar::where('pillar_number', (string)$this->pillar)->value('id'),
                'order_type'              => $this->order_type,
                'transaction_code'        => $this->order_type,
                'division'                => $this->division ?: null,
                'sales_office'            => $this->sales_office ?: null,
                'sales_group'             => $this->sales_group ?: null,
                'customer_id'             => $this->customer_id,
                'ship_to_customer_id'     => $this->ship_to_customer_id ?: $this->customer_id,
                'customer_reference'      => $this->customer_reference ?: null,
                'customer_reference_date' => $this->customer_reference_date ?: null,
                'storage_location'        => $this->storage_location,
                'status'                  => Booking::STATUS_BOOKED,
                'booked_at'               => now(),
                'notes'                   => $this->notes ?: null,
                'created_by'              => Auth::id(),
                'upload_batch_id'         => $this->scrapUploadBatchId,
            ]);

            $itemsToSave = collect($this->items)
                ->when(
                    $this->order_type === 'ZSER',
                    fn ($items) => $items->filter(fn ($item) =>
                        (bool) ($item['selected'] ?? false) && (float) ($item['quantity'] ?? 0) > 0
                    )
                )
                ->values();

            foreach ($itemsToSave as $item) {
                DB::statement('CALL sp_upsert_booking_item(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_item_id)', [
                    $booking->id,
                    $item['item_number'],
                    $item['product_id'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['zds1'] ?? 0,
                    $item['zds2'] ?? 0,
                    $item['zds3'] ?? 0,
                    $item['zlpm'] ?? 0,
                    $item['storage_location'] ?? $this->storage_location,
                    $item['source'] ?? 'manual',
                    !empty($item['scrap_metadata']) ? json_encode($item['scrap_metadata']) : null,
                ]);
            
                $bookingItemId = (int) DB::selectOne('SELECT @p_item_id AS id')->id;
            
                if (!empty($item['scrap_metadata'])) {
                    $this->syncScrapDetails($bookingItemId, $item['scrap_metadata']);
                }
            }

            if ($this->order_type === 'ZSER') {
                $now = now();

                $replacementId = DB::table('tbl_replacements')->insertGetId([
                    'booking_id' => $this->originalBookingSummary['id'],
                    'replacement_number' => $soNumber,
                    'so_number' => $soNumber,
                    'do_number' => $doNumber,
                    'charging_department_id' => (int) $this->replacementChargingDepartmentId,
                    'pull_out_reason_id' => (int) $this->replacementPullOutReasonId,
                    'status' => 'booked',
                    'is_active' => true,
                    'created_by' => Auth::id(),
                    'booked_at' => $now,
                    'notes' => $this->replacementNotes ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($itemsToSave as $item) {
                    DB::table('tbl_replacement_items')->insert([
                        'replacement_id' => $replacementId,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'remarks' => $item['remarks'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $poaId = DB::table('tbl_poa')->insertGetId([
                    'poa_number' => $this->buildPoaNumber(),
                    'poa_type' => 'replacement',
                    'booking_id' => null,
                    'replacement_id' => $replacementId,
                    'pull_out_reason_id' => (int) $this->replacementPullOutReasonId,
                    'status' => 'draft',
                    'is_active' => true,
                    'created_by' => Auth::id(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($itemsToSave as $item) {
                    DB::table('tbl_poa_items')->insert([
                        'poa_id' => $poaId,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'remarks' => $item['remarks'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $this->createdPoaId = $poaId;

            }

            AuditLog::booking(
                bookingId:   $booking->id,
                action:      $this->order_type === 'ZSER' ? 'create_replacement_booking' : 'create_booking',
                description: "Sales document {$soNumber} created with " . $itemsToSave->count() . " item(s). Total: PHP " . number_format($itemsToSave->sum('total_amount'), 2),
                newValues:   [
                    'so_number'            => $soNumber,
                    'do_number'            => $doNumber,
                    'order_type'           => $this->order_type,
                    'pillar'               => $pillarKey,
                    'customer_id'          => $this->customer_id,
                    'ship_to_customer_id'  => $this->ship_to_customer_id ?: $this->customer_id,
                    'ship_to_relation'     => $this->shipToRelation,
                    'item_count'           => $itemsToSave->count(),
                    'total_amount'         => $itemsToSave->sum('total_amount'),
                ]
            );

            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::withRoleSlug('dpc')->get(),
                new \App\Notifications\BookingCreatedNotification($booking)
            );

            $this->createdBookingId = $booking->id;
            $this->createdSoNumber  = $soNumber;
            $this->createdDoNumber  = $doNumber;
        });

        $this->created = true;
    }

    private function syncScrapDetails(int $bookingItemId, array $scrapMetadata): void
    {
        DB::table('tbl_booking_item_scrap_details')
            ->where('booking_item_id', $bookingItemId)
            ->delete();
    
        $rows  = [];
        $order = 0;
    
        foreach ($scrapMetadata as $columnName => $columnValue) {
            // Skip empty column names
            if (empty($columnName)) {
                continue;
            }
            
            $rows[] = [
                'booking_item_id' => $bookingItemId,
                'column_name'     => (string) $columnName,
                'column_value'    => $columnValue === null ? null : (string) $columnValue,
                'sort_order'      => $order++,
                'created_at'      => now(),
                'updated_at'      => now(),
            ];
        }
    
        if (!empty($rows)) {
            DB::table('tbl_booking_item_scrap_details')->insert($rows);
        }
    }

    public function createAnother(): void
    {
        $this->step                    = 1;
        $this->created                 = false;
        $this->createdBookingId        = null;
        $this->createdPoaId            = null;
        $this->createdSoNumber         = '';
        $this->createdDoNumber         = '';
        $this->order_type              = $this->workflowMode === 'replacement' ? 'ZSER' : 'XFRO';
        $this->sales_organization      = '1XXX';
        $this->division                = '00';
        $this->sales_office            = '';
        $this->sales_group             = '';
        $this->pillar                  = '20';
        $this->sold_to                 = '';
        $this->sold_to_name            = '';
        $this->sold_to_search          = '';
        $this->sold_to_address         = '';
        $this->sold_to_region          = '';
        $this->customer_id             = null;
        $this->ship_to                 = '';
        $this->ship_to_name            = '';
        $this->ship_to_search          = '';
        $this->ship_to_address         = '';
        $this->ship_to_region          = '';
        $this->ship_to_customer_id     = null;
        $this->shipToSuggestions       = [];
        $this->showShipToSuggest       = false;
        $this->shipToRelation          = '';
        $this->customer_reference      = '';
        $this->customer_reference_date = '';
        $this->storage_location        = '1001';
        $this->notes                   = '';
        $this->items                   = [];
        $this->editingItemIndex        = null;
        $this->showCustSuggest         = false;
        $this->customerSuggestions     = [];
        $this->showConfirmCreate       = false;
        $this->showConditions          = false;
        $this->sold_to_address         = '';
        $this->ship_to_address         = '';
        $this->scrapFile               = null;
        $this->scrapUploadSummary      = [];
        $this->originalDocumentNo      = '';
        $this->originalBookingSummary  = null;
        $this->originalLookupLoaded    = false;
        $this->replacementOriginalItems = [];
        $this->replacementItemsPage    = 1;
        $this->replacementChargingDepartmentId = '';
        $this->replacementPullOutReasonId = '';
        $this->replacementNotes = '';
        $this->expandedScrapRows       = [];
        $this->resetItemForm();
        $this->resetErrorBag();
        $this->generatePreviewNumbers();
    }

    private function resetItemForm(): void
    {
        $this->item_material_search = '';
        $this->item_material_code   = '';
        $this->item_description     = '';
        $this->item_qty             = '1';
        $this->item_uom             = 'PC';
        $this->item_storage_loc     = '';
        $this->item_cbk_list_price  = 0;
        $this->item_unit_price      = '0';
        $this->item_zds1            = '0';
        $this->item_zds2            = '0';
        $this->item_zds3            = '0';
        $this->item_zlpm            = '0';
        $this->item_net_price       = 0;
        $this->item_total_preview   = 0;
        $this->item_discount_record = null;
        $this->item_has_price_maintenance = false;
        $this->item_scrap_metadata  = null;
        $this->showMatSuggest       = false;
        $this->materialSuggestions  = [];
        $this->showConditions       = false;
    }

    public function render()
    {
        abort_unless(
            $this->workflowMode === 'replacement'
                ? Auth::user()->can('manage-replacements')
                : Auth::user()->isSalesAdmin(),
            403
        );

        if (empty($this->availablePillars)) {
            $this->loadPillars();
        }

        $chargingDepartments = collect();
        $pullOutReasons = collect();

        if ($this->workflowMode === 'replacement') {
            $chargingDepartments = Schema::hasTable('tbl_charging_department')
                ? DB::table('tbl_charging_department')->where('is_active', true)->orderBy('charging_department')->get()
                : collect();
            $pullOutReasons = Schema::hasTable('tbl_pull_out_reasons')
                ? DB::table('tbl_pull_out_reasons')->where('is_active', true)->orderBy('pull_out_reason_code')->get()
                : collect();
        }

        return view('livewire.booking.create-sales-document', [
            'totalAmount' => collect($this->items)->sum('total_amount'),
            'totalQty'    => collect($this->items)->sum('quantity'),
            'chargingDepartments' => $chargingDepartments,
            'pullOutReasons' => $pullOutReasons,
        ])->layout('layouts.app', [
            'title' => $this->workflowMode === 'replacement' ? 'New Replacement' : 'Create Sales Document',
        ]);
    }
}
