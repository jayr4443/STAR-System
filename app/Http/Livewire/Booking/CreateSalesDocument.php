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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CreateSalesDocument extends Component
{
    use WithFileUploads;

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
    /**
     * Indicates the relationship between the selected Sold-To and Ship-To:
     *   'same'      – Ship-To was auto-filled because it matches the Sold-To BP code
     *                 (Sold-to Party acts as its own Ship-to)
     *   'linked'    – A dedicated Ship-to Party row was found via sold_to_bp_code
     *   'different' – User manually chose a Ship-To unrelated to the Sold-To
     *   ''          – Not yet determined
     */
    public string $shipToRelation = '';

    // ── Rest of header ───────────────────────────────────────────────────────
    public string $customer_reference      = '';
    public string $customer_reference_date = '';
    public string $storage_location        = 'PW01';
    public string $notes                   = '';

    public array $items = [];

    // Index of the item currently loaded into the left-hand form for editing.
    // null  => the left panel is in "add new item" mode.
    // int   => the left panel is editing $this->items[$editingItemIndex].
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
    public string $createdSoNumber       = '';
    public string $createdDoNumber       = '';
    public bool   $created               = false;

    public array $availablePillars = [];

    // ── SAP Scrap Upload ─────────────────────────────────────────────────────
    /** @var \Livewire\TemporaryUploadedFile|null */
    public $scrapFile = null;
    public array $scrapUploadSummary = [];
    public bool  $isProcessingScrap  = false;

    // =========================================================================
    // Lifecycle
    // =========================================================================

    protected function headerRules(): array
    {
        return [
            'order_type'              => 'required|in:XFRO,XFRR,XFRW',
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

    /**
     * Region display source for both Sold-To and Ship-To.
     * Uses tbl_customers.region first, then safely falls back to possible
     * legacy fields without requiring extra database columns.
     */
    private function getCustomerRegion(Customer $customer): string
    {
        return (string) (
            $customer->getAttribute('region')
            ?: $customer->getAttribute('sold_to_region')
            ?: $customer->getAttribute('ship_to_region')
            ?: ''
        );
    }


    /**
     * Display discount percentages as clean values for input fields.
     * Examples: 0, 20, 30, 12.5. Avoids 0.00 / 20.00.
     */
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


    /**
     * Resolve the first active Ship-To linked to the selected Sold-To.
     * Prefer normalized FK sold_to_customer_id when the column exists.
     * Fall back to legacy sold_to_bp_code when present.
     * Finally, allow Sold-To to act as its own Ship-To when BP codes match.
     */
    private function findLinkedShipTo(Customer $soldTo): ?Customer
    {
        return Customer::query()
            ->where('is_active', true)
            ->where('acct_group', 'Ship-to Party')
            ->where(function ($query) use ($soldTo) {
                if (\Schema::hasColumn('tbl_customers', 'sold_to_customer_id')) {
                    $query->orWhere('sold_to_customer_id', $soldTo->id);
                }

                if (\Schema::hasColumn('tbl_customers', 'sold_to_bp_code')) {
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

        $this->showCustSuggest    = false;
        $this->customerSuggestions = [];

        // Auto-resolve Ship-To linked to the selected Sold-To.
        $shipTo = $this->findLinkedShipTo($c);

        if ($shipTo) {
            // Found a dedicated Ship-To linked by sold_to_bp_code
            $this->ship_to_customer_id = $shipTo->id;
            $this->ship_to             = (string) $shipTo->bp_code;
            $this->ship_to_name        = $shipTo->name;
            $this->ship_to_search      = "{$shipTo->name} ({$shipTo->bp_code})";
            $this->ship_to_address     = $this->formatCustomerAddress($shipTo);
            $this->ship_to_region      = $this->getCustomerRegion($shipTo);
            $this->shipToRelation      = ((string) $shipTo->bp_code === (string) $c->bp_code) ? 'same' : 'linked';
        } else {
            // No dedicated Ship-To → Sold-To acts as its own Ship-To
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

        // When a Sold-To is selected, prioritise Ship-To rows linked to it.
        $soldToCustomerId = $this->customer_id ?: null;
        $soldToBpCode = $this->sold_to ?: null;

        $this->shipToSuggestions = Customer::query()
            ->where('is_active', true)
            ->where('acct_group', 'Ship-to Party')
            ->when($soldToCustomerId || $soldToBpCode, function ($query) use ($soldToCustomerId, $soldToBpCode) {
                $query->where(function ($q) use ($soldToCustomerId, $soldToBpCode) {
                    if ($soldToCustomerId && \Schema::hasColumn('tbl_customers', 'sold_to_customer_id')) {
                        $q->orWhere('sold_to_customer_id', $soldToCustomerId);
                    }

                    if ($soldToBpCode && \Schema::hasColumn('tbl_customers', 'sold_to_bp_code')) {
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

        $this->showShipToSuggest  = false;
        $this->shipToSuggestions  = [];

        // Tag the relationship for the UI badge.
        $linkedById = $this->customer_id
            && \Schema::hasColumn('tbl_customers', 'sold_to_customer_id')
            && (int) ($c->sold_to_customer_id ?? 0) === (int) $this->customer_id;

        $linkedByBpCode = $this->sold_to
            && \Schema::hasColumn('tbl_customers', 'sold_to_bp_code')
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

        // Reflect maintenance ZDS1-ZDS3 defaults when available, but keep fields editable.
        // Display clean percentage values: 0, 20, 30 instead of 0.00, 20.00, 30.00.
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

    /**
     * Build a single line-item array using the same pricing/discount math
     * everywhere in the component (manual "Add Item", SAP Scrap upload, and
     * post-add condition edits all funnel through here so numbers can never
     * drift apart between entry points).
     */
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
        ?float $cbkListPrice = null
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
            // display only; tbl_booking_items stores product_id, not these duplicated fields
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
            cbkListPrice: $this->item_cbk_list_price
        );

        $this->resetItemForm();
    }

    /**
     * Load an existing line item's data (material, qty, uom, storage, and all
     * discount conditions) into the left-hand form so the person can adjust
     * conditions there, then press "Apply" to save it back. This replaces
     * inline editing directly inside the Sales Document Items table.
     */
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

        $this->showMatSuggest      = false;
        $this->materialSuggestions = [];
        $this->showConditions      = true;

        $this->recalc();
    }

    /**
     * Cancel an in-progress row edit and return the left panel to
     * "add new item" mode without discarding any other items.
     */
    public function cancelItemEdit(): void
    {
        $this->editingItemIndex = null;
        $this->resetItemForm();
    }

    /**
     * Save the conditions currently in the left-hand form back onto the item
     * being edited (identified by editingItemIndex), reusing buildLineItem so
     * the math always matches Add Item / SAP Scrap upload exactly.
     */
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
            cbkListPrice: $this->item_cbk_list_price
        );

        // Preserve the original line/item number instead of re-numbering.
        $updatedItem['item_number'] = $originalItemNumber;

        $this->items[$this->editingItemIndex] = $updatedItem;

        $this->cancelItemEdit();
    }

    /**
     * Single entry point wired to the left panel's primary button. Routes to
     * "add a new item" or "apply changes to the selected row" depending on
     * whether a row is currently selected for editing.
     */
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
            // Removing the row currently open for editing: reset the form.
            $this->cancelItemEdit();
        } elseif ($this->editingItemIndex !== null && $index < $this->editingItemIndex) {
            // Keep the edit pointer aligned after re-indexing below.
            $this->editingItemIndex--;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    // =========================================================================
    // SAP Scrap upload (MB51-style export)
    // =========================================================================

    /**
     * Column header aliases we recognise in the uploaded CSV/XLSX. Matching is
     * case-insensitive and ignores punctuation, so "Amt.in Loc.Cur." and
     * "Amount in Local Currency" both resolve to the same field.
     */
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

    /**
     * Read the uploaded scrap file (CSV or XLSX) into an array of associative
     * rows keyed by the normalized field names above, regardless of the
     * original column order.
     */
    private function readScrapRows(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = $sheet->toArray(null, true, true, false);

        if (empty($rows)) {
            return [];
        }

        $headerRow = array_map(fn($h) => $this->normalizeHeader((string) $h), array_shift($rows));
        $aliases   = $this->scrapColumnAliases();

        // Map each recognised field to the column index that matches it.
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
        foreach ($rows as $row) {
            if (!array_filter($row, fn($v) => $v !== null && $v !== '')) {
                continue; // skip blank rows
            }

            $parsed[] = [
                'material' => isset($colIndex['material']) ? trim((string) ($row[$colIndex['material']] ?? '')) : '',
                'qty'      => isset($colIndex['qty']) ? (float) ($row[$colIndex['qty']] ?? 0) : 0,
                'amount'   => isset($colIndex['amount']) ? (float) ($row[$colIndex['amount']] ?? 0) : 0,
                'uom'      => isset($colIndex['uom']) ? trim((string) ($row[$colIndex['uom']] ?? '')) : '',
                'storage'  => isset($colIndex['storage']) ? trim((string) ($row[$colIndex['storage']] ?? '')) : '',
            ];
        }

        return $parsed;
    }

    /**
     * Process the uploaded SAP Scrap (MB51) file.
     *
     * For every row: match "Material" against tbl_products.material_code.
     * When matched, pull the active Product Price / Discount maintenance
     * record for the currently selected Pillar and use it to populate the
     * unit price and ZDS1-3 defaults (maintenance is authoritative). If no
     * maintenance record exists for that product/pillar, fall back to a unit
     * price derived from the file's "Amt.in Loc.Cur." ÷ "Qty in unit of
     * entry" so the line still has a usable price. Quantity and amount are
     * always taken as absolute values (SAP exports scrap movements as
     * negative quantities/amounts). Each matched row becomes an editable
     * line item — conditions (ZDS1-3, ZLPM) can be adjusted afterwards by
     * clicking the row and using the Item Data panel on the left.
     */
    public function processScrapFile(): void
    {
        $this->resetErrorBag('scrapFile');
        $this->scrapUploadSummary = [];

        $this->validate([
            'scrapFile' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
        ]);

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

            // Maintenance price is authoritative when it exists. Otherwise
            // derive a unit price from the file's own amount ÷ quantity so
            // the line is still usable, and flag it as manual/no-maintenance.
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

            $this->items[] = $this->buildLineItem(
                product: $product,
                qty: $qty,
                unitPrice: $unitPrice,
                zds1: $zds1,
                zds2: $zds2,
                zds3: $zds3,
                zlpmPerUnit: 0.0,
                discountRecord: $discountRecord,
                storageLocation: $row['storage'] ?: $this->storage_location,
                cbkListPrice: $unitPrice
            );

            $matched++;
        }

        $this->scrapUploadSummary = [
            'total_rows' => count($rows),
            'matched'    => $matched,
            'skipped'    => $skipped,
            'unmatched'  => array_values(array_unique($unmatched)),
        ];

        $this->scrapFile        = null;
        $this->isProcessingScrap = false;
    }

    // =========================================================================
    // Document creation
    // =========================================================================

    private function validateDiscountsWithSP(): bool
    {
        // ZDS1-ZDS3 are manual/open fields. Maintenance values are used only as defaults.
        // Validate only the normal percentage range; do not block values because of maintenance max.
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

    private function generatePreviewNumbers(): void
    {
        $numbers = $this->buildDocumentNumbers();

        $this->preview_so_number = $numbers['so_number'];
        $this->preview_do_number = $numbers['do_number'];
    }

    public function createSalesDocument(): void
    {
        abort_unless(Auth::user()->isSalesAdmin(), 403);

        if (empty($this->items)) {
            $this->addError('items', 'Please add at least one item.');
            return;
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
            ]);

            foreach ($this->items as $item) {
                DB::statement('CALL sp_upsert_booking_item(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_item_id)', [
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
                ]);
            }

            AuditLog::booking(
                bookingId:   $booking->id,
                action:      'create_booking',
                description: "Sales document {$soNumber} created with " . count($this->items) . " item(s). Total: ₱" . number_format(collect($this->items)->sum('total_amount'), 2),
                newValues:   [
                    'so_number'            => $soNumber,
                    'do_number'            => $doNumber,
                    'order_type'           => $this->order_type,
                    'pillar'               => $pillarKey,
                    'customer_id'          => $this->customer_id,
                    'ship_to_customer_id'  => $this->ship_to_customer_id ?: $this->customer_id,
                    'ship_to_relation'     => $this->shipToRelation,
                    'item_count'           => count($this->items),
                    'total_amount'         => collect($this->items)->sum('total_amount'),
                ]
            );

            // \Illuminate\Support\Facades\Notification::send(
            //     \App\Models\User::role('dpc')->get(),
            //     new \App\Notifications\BookingCreatedNotification($booking)
            // );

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

    public function createAnother(): void
    {
        $this->step                    = 1;
        $this->created                 = false;
        $this->createdBookingId        = null;
        $this->createdSoNumber         = '';
        $this->createdDoNumber         = '';
        $this->order_type              = 'XFRO';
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
        $this->showMatSuggest       = false;
        $this->materialSuggestions  = [];
        $this->showConditions       = false;
    }

    public function render()
    {
        abort_unless(Auth::user()->isSalesAdmin(), 403);

        if (empty($this->availablePillars)) {
            $this->loadPillars();
        }

        return view('livewire.booking.create-sales-document', [
            'totalAmount' => collect($this->items)->sum('total_amount'),
            'totalQty'    => collect($this->items)->sum('quantity'),
        ])->layout('layouts.app', ['title' => 'Create Sales Document']);
    }
}