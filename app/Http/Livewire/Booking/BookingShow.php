<?php

namespace App\Http\Livewire\Booking;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Discount;
use App\Models\Picklist;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\AuditLog;
use App\Models\Customer;
use App\Models\Pillar;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;


class BookingShow extends Component
{
    private const MAX_DISCOUNT_PCT = 20.0;
    public Booking $booking;
    public int $bookingId;
    // Active tab: 'details' | 'audit'
    public string $activeTab = 'details';

    // ── Delete DO modal ──────────────────────────────────────────────────────
    public bool   $showDeleteDOModal = false;
    public string $deleteDORemarks  = '';

    // ── Edit mode ────────────────────────────────────────────────────────────
    public bool   $editMode       = false;
    public array  $editItems      = [];
    public string $editNotes      = '';
    public string $editSoldTo = '';
    public string $editSoldToName = '';
    public ?int $editCustomerId = null;
    public string $editShipTo = '';
    public string $editShipToName = '';
    public ?int $editShipToCustomerId = null;
    public string $editSoldToAddress = '';
    public string $editShipToAddress = '';
    public string $editSoldToRegion = '';
    public string $editShipToRegion = '';
    public string $editShipToSearch = '';
    public array $editShipToSuggestions = [];
    public bool $editShowShipToSuggest = false;
    public string $editShipToRelation = '';
    public string $viewSoldToAddress = '';
    public string $viewShipToAddress = '';
    public string $editPillar = '';
    public array $availablePillars = [];

    // Edit — add new item form
    public string $edit_material_search    = '';
    public array  $edit_mat_suggestions    = [];
    public bool   $edit_show_mat_suggest   = false;
    public string $edit_material_code      = '';
    public string $edit_description        = '';
    public string $edit_qty                = '1';
    public string $edit_uom                = 'PC';
    public float  $edit_cbk_price          = 0;
    public string $edit_unit_price         = '0';
    public string $edit_zds1               = '0';
    public string $edit_zds2               = '0';
    public string $edit_zds3               = '0';
    public string $edit_zlpm               = '0';
    public float  $edit_net_price          = 0;
    public float  $edit_total_preview      = 0;
    public ?array $edit_discount_record    = null;
    public bool   $edit_show_conditions    = false;
    public string $editSoldToSearch = '';
    public array $editCustomerSuggestions = [];
    public bool $editShowCustSuggest = false;
    // Row-level material search
    public array $rowSuggestions     = [];
    public array $showRowSuggestions = [];
    public string $viewSoldToRegion = '';
    public string $viewShipToRegion = '';
    // Audit trail data
    public Collection $auditLogs;



    private function refreshCustomerAddresses(): void
    {
        // Same rule as CreateSalesDocument:
        // 1) Sold-To comes from booking.sold_to/customer_id.
        // 2) Ship-To comes from booking.ship_to_customer_id / booking.ship_to when saved.
        // 3) If missing, resolve linked Ship-To by sold_to_bp_code or same BP code.
        $soldToBp = $this->booking->sold_to ?: (string) ($this->booking->customer?->bp_code ?? '');

        $soldToCustomer = $soldToBp !== ''
            ? Customer::where('bp_code', $soldToBp)
                ->where('acct_group', 'Sold-to Party')
                ->first()
            : $this->booking->customer;

        if (!$soldToCustomer && $this->booking->customer_id) {
            $soldToCustomer = Customer::find($this->booking->customer_id);
        }

        $shipToCustomer = null;

        if ($this->booking->ship_to_customer_id) {
            $shipToCustomer = Customer::find($this->booking->ship_to_customer_id);
        }

        if (!$shipToCustomer && $this->booking->ship_to) {
            $shipToCustomer = Customer::where('bp_code', $this->booking->ship_to)
                ->where('acct_group', 'Ship-to Party')
                ->first();
        }

        if (!$shipToCustomer && $soldToCustomer) {
            $shipToCustomer = $this->resolveShipToForSoldTo($soldToCustomer);
        }

        if (!$shipToCustomer) {
            $shipToCustomer = $soldToCustomer;
        }

        $this->booking->sold_to = $this->booking->sold_to ?: (string) ($soldToCustomer?->bp_code ?? '');
        $this->booking->sold_to_name = $this->booking->sold_to_name ?: (string) ($soldToCustomer?->name ?? '');
        $this->booking->ship_to = $this->booking->ship_to ?: (string) ($shipToCustomer?->bp_code ?? $soldToCustomer?->bp_code ?? '');
        $this->booking->ship_to_name = $this->booking->ship_to_name ?: (string) ($shipToCustomer?->name ?? $soldToCustomer?->name ?? '');

        $this->viewSoldToAddress = (string) ($soldToCustomer?->address ?? '');
        $this->viewShipToAddress = (string) ($shipToCustomer?->address ?? $this->viewSoldToAddress);

        $this->viewSoldToRegion = trim(collect([
            $soldToCustomer?->city_municipality ?? null,
            $soldToCustomer?->region ?? null,
        ])->filter()->implode(', '));

        $this->viewShipToRegion = trim(collect([
            $shipToCustomer?->city_municipality ?? $soldToCustomer?->city_municipality ?? null,
            $shipToCustomer?->region ?? $soldToCustomer?->region ?? null,
        ])->filter()->implode(', '));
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

    private function formatCustomerRegion(?Customer $customer): string
    {
        if (!$customer) {
            return '';
        }

        return collect([
            $customer->getAttribute('city_municipality'),
            $customer->getAttribute('region'),
        ])
            ->filter(fn($value) => filled($value))
            ->unique()
            ->implode(', ');
    }

    private function resolveShipToForSoldTo(Customer $soldTo): ?Customer
    {
        return Customer::where('is_active', true)
            ->where('acct_group', 'Ship-to Party')
            ->where(function ($q) use ($soldTo) {
                $q->where('sold_to_bp_code', $soldTo->bp_code)
                  ->orWhere('bp_code', $soldTo->bp_code);
            })
            ->orderByRaw('CASE WHEN bp_code = ? THEN 0 ELSE 1 END', [$soldTo->bp_code])
            ->orderBy('bp_code')
            ->first();
    }

    private function pillarKeyFromNumber($pillarNumber): string
    {
        return match ((string) $pillarNumber) {
            '10' => 'new_market_10',
            '20' => 'gentrade_20',
            '70' => 'new_market_70',
            default => (string) ($pillarNumber ?: 'gentrade_20'),
        };
    }

    public function formatQty($qty): string
    {
        $value = (float) $qty;

        if (floor($value) == $value) {
            return number_format($value, 0);
        }

        return rtrim(rtrim(number_format($value, 3, '.', ','), '0'), '.');
    }

    public function formatPercent($value): string
    {
        $value = max(0, (float) ($value ?? 0));
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') ?: '0';
    }

    public function formatMaxPercent($value): string
    {
        $value = max(0, (float) ($value ?? 0));
        if ($value > 0 && $value <= 1) {
            $value *= 100;
        }

        return $this->formatPercent($value);
    }

    private function percentInput($value): string
    {
        return $this->formatPercent($value);
    }

    /**
     * Normalize a maintained discount value to a percent number for display.
     * Handles legacy decimal-fraction values (0.20) as well as percent values (20).
     */
    public function displayDiscountPct($value): string
    {
        return $this->formatPercent($this->pctForInput($value));
    }

    /**
     * Normalize maintained discount values for math/display.
     * Database records may store 20 as 20% or 0.20 as 20%.
     */
    private function pctForInput($value): float
    {
        $value = max(0, (float)($value ?? 0));
        return ($value > 0 && $value <= 1) ? $value * 100 : $value;
    }

    /**
     * Normalize max_value_pct to decimal fraction for floor/max discount calculations.
     * Examples: 20 => 0.20, 0.20 => 0.20.
     */
    private function pctAsDecimal($value): float
    {
        $value = max(0, (float)($value ?? 0));
        return $value > 1 ? $value / 100 : $value;
    }

    private function discountPayload($discount): ?array
    {
        if (!$discount) {
            return null;
        }

        return [
            'max_value_pct' => $this->pctAsDecimal($discount->max_value_pct ?? 0),
            'zslp'          => (float)($discount->zslp ?? 0),
        ];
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
            return Discount::findForMaterial($materialCode, $pillar);
        }
    }

    /**
     * Get booking item count using stored function
     */
    private function getBookingItemCount(int $bookingId): int
    {
        try {
            $result = DB::selectOne('SELECT fn_booking_item_count(?) as item_count', [$bookingId]);
            return (int)($result->item_count ?? 0);
        } catch (\Exception $e) {
            return BookingItem::where('booking_id', $bookingId)->count();
        }
    }

        public function mount(int $id): void
        {
            $this->bookingId = $id;

            // Load booking without items relationship — items loaded via LEFT JOIN below
            $this->booking = Booking::with([
                'creator:id,name',
                'shipToCustomer:id,bp_code,name,address,region,city_municipality',
            ])->findOrFail($id);

            // Override items with LEFT JOIN query so material_description/brand/uom
            // always resolve from tbl_products when not stored on the booking item itself
            $this->booking->setRelation('items', $this->loadItemsWithProduct($id));

            abort_unless(Auth::check(), 403);
            $this->auditLogs = collect();
            $this->refreshCustomerAddresses();

            AuditLog::booking(
                bookingId: $this->booking->id,
                action: 'view_booking',
                description: "Booking {$this->booking->so_number} viewed."
            );
        }

    private function loadItemsWithProduct(int $bookingId): \Illuminate\Support\Collection
    {
        return DB::table('tbl_booking_items as bi')
            ->leftJoin('tbl_products as p', 'p.id', '=', 'bi.product_id')
            ->where('bi.booking_id', $bookingId)
            ->select([
                'bi.id',
                'bi.booking_id',
                'bi.item_number',
                'bi.product_id',
                'p.material_code',
                DB::raw('p.material_description as material_description'),
                DB::raw('p.unit_of_measure as unit_of_measure'),
                DB::raw('p.brand as brand'),
                'bi.quantity',
                'bi.unit_price',
                'bi.net_price',
                'bi.total_amount',
                'bi.discount_zds1',
                'bi.discount_zds2',
                'bi.discount_zds3',
                'bi.discount_zlpm',
                'bi.discount_zlpm_total',
                'bi.source',
                'bi.scrap_metadata',
            ])
            ->orderBy('bi.item_number')
            ->get();
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab;
        if ($tab === 'audit') {
            $this->loadAuditLogs();
        }
    }

    public function loadAuditLogs(): void
    {
        $this->auditLogs = AuditLog::forBooking($this->booking->id)
            ->map(function ($log) {
                $style = AuditLog::badgeStyle($log->action);
                return (object)[
                    'id'          => $log->id,
                    'action'      => $log->action,
                    'label'       => AuditLog::label($log->action),
                    'description' => $log->description,
                    'remarks'     => $log->remarks,
                    'old_values'  => $log->old_values ? json_decode($log->old_values, true) : null,
                    'new_values'  => $log->new_values ? json_decode($log->new_values, true) : null,
                    'performed_by_name' => $log->performed_by
                        ? (DB::table('tbl_users')->where('id', $log->performed_by)->value('name') ?? 'Unknown')
                        : 'System',
                    'created_at'  => \Carbon\Carbon::parse($log->created_at)->format('M d, Y h:i:s A'),
                    'badge_bg'    => $style['bg'],
                    'badge_color' => $style['color'],
                    'ip_address'  => $log->ip_address,
                ];
            });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DELETE DO using stored procedure
    // ─────────────────────────────────────────────────────────────────────────

    public function confirmDeleteDO(): void
    {
        $this->deleteDORemarks  = '';
        $this->showDeleteDOModal = true;
    }

    public function closeDeleteDOModal(): void
    {
        $this->showDeleteDOModal = false;
        $this->deleteDORemarks  = '';
    }

    public function deleteDO(): void
    {
        if (empty(trim($this->deleteDORemarks))) {
            $this->addError('deleteDORemarks', 'Remarks are required.');
            return;
        }

        if (empty($this->booking->do_number)) {
            session()->flash('error', 'This booking has no DO to delete.');
            return;
        }

        $oldDoNumber = $this->booking->do_number;
        $oldStatus   = $this->booking->status;
        $remarks     = trim($this->deleteDORemarks);

        try {
            DB::transaction(function () use ($oldDoNumber, $oldStatus, $remarks) {
                $this->booking->picklists()
                    ->where('status', '!=', 'cancelled')
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);

                $this->booking->do_number = null;
                $this->booking->status    = Booking::STATUS_BOOKED;
                $this->booking->save();

                AuditLog::booking(
                    bookingId: $this->booking->id,
                    action: 'delete_do',
                    description: "DO {$oldDoNumber} deleted from booking {$this->booking->so_number}. Booking reset to Booked. Reason: {$remarks}",
                    oldValues: ['do_number' => $oldDoNumber, 'status' => $oldStatus],
                    newValues: ['do_number' => null, 'status' => Booking::STATUS_BOOKED],
                );
            });

            $this->booking->refresh();
            $this->booking->load(['creator:id,name', 'customer:id,bp_code,name,address']);
            $this->booking->setRelation('items', $this->loadItemsWithProduct($this->booking->id));
            $this->refreshCustomerAddresses();
            $this->closeDeleteDOModal();

            session()->flash('success', "DO {$oldDoNumber} deleted. Booking is now editable.");
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to delete DO: ' . $e->getMessage());
        }
    }

    /**
     * Load booking items with computed values using v_booking_items_full view
     */
    private function loadBookingItemsFull(int $bookingId): array
    {
        try {
            $items = DB::table('v_booking_items_full')
                ->where('booking_id', $bookingId)
                ->orderBy('item_number')
                ->get();

            if ($items->isNotEmpty()) {
                return $items->toArray();
            }
        } catch (\Exception $e) {
            // Continue to safe joined fallback below.
        }

        return $this->loadItemsWithProduct($bookingId)->toArray();
    }

    public function updatedEditSoldToSearch(): void
    {
        $q = trim($this->editSoldToSearch);

        if (strlen($q) < 1) {
            $this->editCustomerSuggestions = [];
            $this->editShowCustSuggest = false;
            return;
        }

        $exactCustomer = Customer::where('is_active', true)
            ->where('acct_group', 'Sold-to Party')
            ->where(function ($query) use ($q) {
                $query->where('bp_code', $q)
                    ->orWhere('name', $q);
            })
            ->first();

        if ($exactCustomer) {
            $this->selectEditCustomer($exactCustomer->id);
            return;
        }

        $this->editCustomerSuggestions = Customer::where('is_active', true)
            ->where('acct_group', 'Sold-to Party')
            ->where(fn($query) => $query
                ->where('name', 'like', "%{$q}%")
                ->orWhereRaw('CAST(bp_code AS CHAR) LIKE ?', ["%{$q}%"]))
            ->select('id', 'bp_code', 'name', 'city_municipality', 'pillar', 'address')
            ->limit(8)
            ->get()
            ->map(fn($c) => [
                'id'      => $c->id,
                'bp_code' => $c->bp_code,
                'name'    => $c->name,
                'city'    => $c->city_municipality,
                'pillar'  => $c->pillar,
            ])
            ->toArray();

        $this->editShowCustSuggest = !empty($this->editCustomerSuggestions);
    }

    public function selectEditCustomer(int $id): void
    {
        $c = Customer::find($id);

        if (!$c) {
            return;
        }

        $this->editCustomerId = $c->id;
        $this->editSoldTo = (string) $c->bp_code;
        $this->editSoldToName = $c->name;
        $this->editSoldToSearch = $c->name . ' (' . $c->bp_code . ')';
        $this->editSoldToAddress = $this->formatCustomerAddress($c);
        $this->editSoldToRegion = $this->formatCustomerRegion($c);
        $this->editPillar = $this->pillarKeyFromNumber($c->pillar);

        $shipTo = $this->resolveShipToForSoldTo($c);

        if ($shipTo) {
            $this->editShipToCustomerId = $shipTo->id;
            $this->editShipTo = (string) $shipTo->bp_code;
            $this->editShipToName = $shipTo->name;
            $this->editShipToSearch = $shipTo->name . ' (' . $shipTo->bp_code . ')';
            $this->editShipToAddress = $this->formatCustomerAddress($shipTo);
            $this->editShipToRegion = $this->formatCustomerRegion($shipTo);
            $this->editShipToRelation = ((string) $shipTo->bp_code === (string) $c->bp_code) ? 'same' : 'linked';
        } else {
            $this->editShipToCustomerId = $c->id;
            $this->editShipTo = (string) $c->bp_code;
            $this->editShipToName = $c->name;
            $this->editShipToSearch = $c->name . ' (' . $c->bp_code . ')';
            $this->editShipToAddress = $this->editSoldToAddress;
            $this->editShipToRegion = $this->editSoldToRegion;
            $this->editShipToRelation = 'same';
        }

        $this->editShowCustSuggest = false;
        $this->editCustomerSuggestions = [];
        $this->editShowShipToSuggest = false;
        $this->editShipToSuggestions = [];
    }

    public function updatedEditShipToSearch(): void
    {
        $q = trim($this->editShipToSearch);

        if (strlen($q) < 1) {
            $this->editShipToSuggestions = [];
            $this->editShowShipToSuggest = false;
            return;
        }

        $soldToBpCode = $this->editSoldTo ?: null;

        $this->editShipToSuggestions = Customer::where('is_active', true)
            ->where('acct_group', 'Ship-to Party')
            ->when($soldToBpCode, fn($query) =>
                $query->where(function ($q2) use ($soldToBpCode) {
                    $q2->where('sold_to_bp_code', $soldToBpCode)
                       ->orWhere('bp_code', $soldToBpCode);
                })
            )
            ->where(fn($query) => $query
                ->where('name', 'like', "%{$q}%")
                ->orWhereRaw('CAST(bp_code AS CHAR) LIKE ?', ["%{$q}%"]))
            ->select('id', 'bp_code', 'name', 'address', 'sold_to_bp_code')
            ->limit(8)
            ->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'bp_code' => $c->bp_code,
                'name' => $c->name,
                'address' => $c->address ?? '—',
                'sold_to_bp_code' => $c->sold_to_bp_code,
            ])
            ->toArray();

        $this->editShowShipToSuggest = !empty($this->editShipToSuggestions);
    }

    public function selectEditShipTo(int $id): void
    {
        $c = Customer::find($id);

        if (!$c) {
            return;
        }

        $this->editShipToCustomerId = $c->id;
        $this->editShipTo = (string) $c->bp_code;
        $this->editShipToName = $c->name;
        $this->editShipToSearch = $c->name . ' (' . $c->bp_code . ')';
        $this->editShipToAddress = $this->formatCustomerAddress($c);
        $this->editShipToRegion = $this->formatCustomerRegion($c);

        if ($this->editSoldTo && (string) $c->sold_to_bp_code === $this->editSoldTo) {
            $this->editShipToRelation = 'linked';
        } elseif ($this->editSoldTo && (string) $c->bp_code === $this->editSoldTo) {
            $this->editShipToRelation = 'same';
        } else {
            $this->editShipToRelation = 'different';
        }

        $this->editShowShipToSuggest = false;
        $this->editShipToSuggestions = [];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // EDIT MODE — open / cancel
    // ─────────────────────────────────────────────────────────────────────────

    public function openEdit(): void
    {
        if ($this->booking->status !== Booking::STATUS_BOOKED) {
            session()->flash('error', 'Booking can only be edited when status is Booked (no active picklist).');
            return;
        }

        $this->editNotes = $this->booking->notes ?? '';
        $this->editCustomerId = $this->booking->customer_id;
        $this->editSoldTo = $this->booking->sold_to ?: (string) ($this->booking->customer?->bp_code ?? '');
        $this->editSoldToName = $this->booking->sold_to_name ?: (string) ($this->booking->customer?->name ?? '');
        $this->editSoldToSearch = trim($this->editSoldToName . ' (' . $this->editSoldTo . ')');
        $this->editSoldToAddress = $this->viewSoldToAddress;
        $this->editSoldToRegion = $this->viewSoldToRegion;
        $this->editPillar = $this->booking->pillar ?? '';

        // Keep Booking Show behavior the same as Create Sales Document:
        // resolve Ship-To from the selected Sold-To using sold_to_bp_code or same BP code.
        $soldToCustomer = $this->editSoldTo
            ? Customer::where('bp_code', $this->editSoldTo)
                ->where('acct_group', 'Sold-to Party')
                ->first()
            : null;

        if ($soldToCustomer) {
            $this->editCustomerId = $soldToCustomer->id;
            $this->editSoldToAddress = $this->formatCustomerAddress($soldToCustomer);
            $this->editSoldToRegion = $this->formatCustomerRegion($soldToCustomer);
        }

        $resolvedShipTo = $soldToCustomer ? $this->resolveShipToForSoldTo($soldToCustomer) : null;

        if ($resolvedShipTo) {
            $this->editShipToCustomerId = $resolvedShipTo->id;
            $this->editShipTo = (string) $resolvedShipTo->bp_code;
            $this->editShipToName = $resolvedShipTo->name;
            $this->editShipToSearch = $resolvedShipTo->name . ' (' . $resolvedShipTo->bp_code . ')';
            $this->editShipToAddress = $this->formatCustomerAddress($resolvedShipTo);
            $this->editShipToRegion = $this->formatCustomerRegion($resolvedShipTo);
            $this->editShipToRelation = ((string) $resolvedShipTo->bp_code === (string) $this->editSoldTo) ? 'same' : 'linked';
        } else {
            $this->editShipToCustomerId = $this->booking->ship_to_customer_id ?: $this->booking->customer_id;
            $this->editShipTo = $this->editSoldTo;
            $this->editShipToName = $this->editSoldToName;
            $this->editShipToSearch = trim($this->editShipToName . ' (' . $this->editShipTo . ')');
            $this->editShipToAddress = $this->editSoldToAddress;
            $this->editShipToRegion = $this->editSoldToRegion;
            $this->editShipToRelation = 'same';
        }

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
        
        // Use v_booking_items_full for items with computed values
        $items = $this->loadBookingItemsFull($this->booking->id);
        
        $this->editItems = collect($items)->map(function ($item) {
            $product = !empty($item->product_id) ? Product::find($item->product_id) : null;

        $row = [
            'id'                   => $item->id ?? null,
            'product_id'           => $item->product_id ?? null,
            'material_code'        => $item->material_code ?? $product?->material_code ?? '',
            'material_description' => $item->material_description ?? $product?->material_description ?? '',
            'unit_of_measure'      => $item->unit_of_measure ?? $product?->unit_of_measure ?? 'PC',
            'brand'                => $item->brand ?? $product?->brand ?? '',
            'quantity'             => (float)($item->quantity ?? 0),
            'unit_price'           => (float)($item->unit_price ?? 0),
            'discount_zds1'        => $this->pctForInput($item->discount_zds1 ?? 0),
            'discount_zds2'        => $this->pctForInput($item->discount_zds2 ?? 0),
            'discount_zds3'        => $this->pctForInput($item->discount_zds3 ?? 0),
            'discount_zlpm'        => (float)($item->discount_zlpm ?? 0),
            'net_price'            => (float)($item->net_price ?? 0),
            'total_amount'         => (float)($item->total_amount ?? 0),
            'computed_net_price'   => (float)($item->computed_net_price ?? 0),
            'combined_disc_pct'    => (float)($item->combined_disc_pct ?? 0),
            'computed_total'       => (float)($item->computed_total ?? 0),
            'max_discount_pct'     => 0,
            'source'               => $item->source ?? 'manual',
            'scrap_metadata'       => $item->scrap_metadata ?? null,
        ];

            return $row;
        })->toArray();

        $this->resetEditItemForm();
        $this->editMode = true;
    }
    
    public function cancelEdit(): void
    {
        $this->editMode = false;
        $this->resetEditItemForm();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ROW-LEVEL RECALC with combined discount
    // ─────────────────────────────────────────────────────────────────────────

    public function updateEditItem(int $idx, string $field, $value): void
    {
        if ($field === 'material_code') {
            $code = trim((string) $value);
            $product = $code !== '' ? Product::where('material_code', $code)->first() : null;

            if ($product) {
                $duplicate = collect($this->editItems)
                    ->filter(fn($row, $i) => $i !== $idx && (int)($row['product_id'] ?? 0) === (int)$product->id)
                    ->isNotEmpty();

                if ($duplicate) {
                    $this->addError('editItems.' . $idx . '.material_code', 'This material already exists in another row.');
                    return; // leave editItems[$idx] untouched — input reverts on re-render
                }
            }

            // Valid code (or cleared/blank) — remove any stale error for this row
            $this->resetErrorBag('editItems.' . $idx . '.material_code');
        }

        if (in_array($field, ['discount_zds1', 'discount_zds2', 'discount_zds3'], true)) {
            $value = min(100, max(0, (float) $this->pctForInput($value)));
        }

        $this->editItems[$idx][$field] = $value;
        $this->recalcRow($idx);
    }

    public function removeEditItem(int $idx): void
    {
        array_splice($this->editItems, $idx, 1);
        $this->editItems = array_values($this->editItems);
    }

    /**
     * Recalculate row using stored functions
     */
    private function recalcRow(int $idx): void
    {
        if (!isset($this->editItems[$idx])) return;

        $row   = &$this->editItems[$idx];
        $price = max(0, (float)($row['unit_price'] ?? 0));
        $zds1  = min(100, max(0, (float)($row['discount_zds1'] ?? 0)));
        $zds2  = min(100, max(0, (float)($row['discount_zds2'] ?? 0)));
        $zds3  = min(100, max(0, (float)($row['discount_zds3'] ?? 0)));
        $zlpm  = max(0, (float)($row['discount_zlpm'] ?? 0));
        $qty   = max(0, (float)($row['quantity'] ?? 0));

        try {
            $result = DB::selectOne(
                'SELECT fn_net_price(?,?,?,?) AS net_price,
                        fn_booking_item_total(?,?,?,?,?,?) AS total_amount,
                        ROUND(? * ?, 2) AS zlpm_total,
                        fn_combined_disc_pct(?,?,?) AS combined_disc_pct',
                [$price, $zds1, $zds2, $zds3,
                 $qty, $price, $zds1, $zds2, $zds3, $zlpm,
                 $zlpm, $qty,
                 $zds1, $zds2, $zds3]
            );

            $row['discount_zlpm_total'] = (float)($result->zlpm_total ?? 0);
            $row['net_price']           = (float)($result->net_price ?? 0);
            $row['total_amount']        = (float)($result->total_amount ?? 0);
            $row['combined_disc_pct']   = (float)($result->combined_disc_pct ?? 0);
            return;
        } catch (\Exception $e) {
            // Fallback calculation when stored functions are not yet patched.
        }

        $subtotal  = $price * $qty;
        $afterZds1 = $subtotal * (1 - $zds1 / 100);
        $afterZds2 = $afterZds1 * (1 - $zds2 / 100);
        $afterZds3 = $afterZds2 * (1 - $zds3 / 100);
        $zlpmTotal = $zlpm * $qty;
        $total     = max(0, $afterZds3 - $zlpmTotal);

        $row['discount_zlpm_total'] = round($zlpmTotal, 2);
        $row['net_price']           = $qty > 0 ? round($total / $qty, 2) : 0;
        $row['total_amount']        = round($total, 2);
        $row['combined_disc_pct']   = $this->getCombinedDiscountPct($zds1, $zds2, $zds3);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ADD NEW ITEM (via search)
    // ─────────────────────────────────────────────────────────────────────────

    public function updatedEditMaterialSearch(): void
    {
        $q = trim($this->edit_material_search);
        if (strlen($q) < 1) {
            $this->edit_mat_suggestions  = [];
            $this->edit_show_mat_suggest = false;
            return;
        }
        $this->edit_mat_suggestions = Product::where('is_active', true)
            ->where(fn($query) => $query
                ->where('material_code', 'like', "%{$q}%")
                ->orWhere('material_description', 'like', "%{$q}%"))
            ->select('id', 'material_code', 'material_description', 'unit_of_measure', 'brand')
            ->limit(10)->get()
            ->map(fn($p) => [
                'material_code' => $p->material_code,
                'description'   => $p->material_description,
                'uom'           => $p->unit_of_measure,
                'brand'         => $p->brand ?? '',
            ])
            ->toArray();
        $this->edit_show_mat_suggest = !empty($this->edit_mat_suggestions);
    }

    public function selectEditMaterial(string $code): void
    {
        $p = Product::where('material_code', $code)->first();
        if (!$p) return;

        $this->edit_material_code    = $p->material_code;
        $this->edit_description      = $p->material_description;
        $this->edit_uom              = $p->unit_of_measure;
        $this->edit_material_search  = $p->material_code . ' – ' . $p->material_description;
        $this->edit_show_mat_suggest = false;
        $this->edit_mat_suggestions  = [];

        $pillarNumber = $this->bookingPillarNumber();

        $pillarModel = Pillar::where('pillar_number', (string)$pillarNumber)->first();
        $price = $pillarModel ? ProductPrice::where('product_id', $p->id)
            ->where('pillar_id', $pillarModel->id)
            ->where('is_active', true)
            ->first() : null;

        $listPrice = $price ? (float)$price->unit_price : 0;
        $this->edit_cbk_price  = $listPrice;
        $this->edit_unit_price = (string)$listPrice;

        // Use stored procedure to find discount
        $discount = $this->findDiscountWithSP($code, (int)$pillarNumber);
        $this->edit_discount_record = $this->discountPayload($discount);

        // Reflect maintained ZDS defaults when they exist, but keep fields editable.
        $this->edit_zds1 = $this->percentInput($this->pctForInput($price?->discount_zds1_max ?? 0));
        $this->edit_zds2 = $this->percentInput($this->pctForInput($price?->discount_zds2_max ?? 0));
        $this->edit_zds3 = $this->percentInput($this->pctForInput($price?->discount_zds3_max ?? 0));
        $this->edit_zlpm = '0';
        $this->edit_show_conditions = true;
        $this->recalcNewItem();
    }

    public function updatedEditUnitPrice(): void { $this->recalcNewItem(); }
    public function updatedEditZds1():      void { $this->edit_zds1 = (string) $this->pctForInput($this->edit_zds1); $this->recalcNewItem(); }
    public function updatedEditZds2():      void { $this->edit_zds2 = (string) $this->pctForInput($this->edit_zds2); $this->recalcNewItem(); }
    public function updatedEditZds3():      void { $this->edit_zds3 = (string) $this->pctForInput($this->edit_zds3); $this->recalcNewItem(); }
    public function updatedEditZlpm():      void { $this->recalcNewItem(); }
    public function updatedEditQty():       void { $this->recalcNewItem(); }

    private function recalcNewItem(): void
    {
        $price = (float)$this->edit_unit_price;
        $zds1  = min(100, max(0, (float)$this->edit_zds1));
        $zds2  = min(100, max(0, (float)$this->edit_zds2));
        $zds3  = min(100, max(0, (float)$this->edit_zds3));
        $zlpm  = max(0, (float)$this->edit_zlpm);
        $qty   = max(0, (float)$this->edit_qty);

        $subtotal  = $price * $qty;
        $afterZds1 = $subtotal * (1 - $zds1 / 100);
        $afterZds2 = $afterZds1 * (1 - $zds2 / 100);
        $afterZds3 = $afterZds2 * (1 - $zds3 / 100);
        $net       = max(0, $afterZds3 - ($zlpm * $qty));

        $this->edit_net_price     = $qty > 0 ? round($net / $qty, 2) : 0;
        $this->edit_total_preview = round($net, 2);
    }

    public function addEditItem(): void
    {
        $this->validate([
            'edit_material_code' => 'required|string|max:50|exists:tbl_products,material_code',
            'edit_qty'           => 'required|numeric|min:0.001',
            'edit_unit_price'    => 'required|numeric|min:0',
        ]);

        $productId = Product::where('material_code', $this->edit_material_code)->value('id');

        $alreadyExists = collect($this->editItems)
            ->contains(fn($row) => (int)($row['product_id'] ?? 0) === (int)$productId);

        if ($alreadyExists) {
            $this->addError('edit_material_code', 'This material is already in the item list. Edit its quantity on the existing row instead.');
            return;
        }

        $this->recalcNewItem();

        $qty   = (float)$this->edit_qty;
        $price = (float)$this->edit_unit_price;
        $zds1  = (float)$this->edit_zds1;
        $zds2  = (float)$this->edit_zds2;
        $zds3  = (float)$this->edit_zds3;
        $zlpm  = (float)$this->edit_zlpm;

        $combinedSum = $zds1 + $zds2 + $zds3;
        $rawMax      = (float)($this->edit_discount_record['max_value_pct'] ?? 0);
        $maxAllowed  = $rawMax > 0 ? $rawMax * 100 : self::MAX_DISCOUNT_PCT;

        if ($combinedSum > $maxAllowed) {
            $this->addError('edit_zds1', 'Combined discount cannot exceed ' . round($maxAllowed, 2) . '%.');
            return;
        }

        $combinedDiscPct = $this->getCombinedDiscountPct($zds1, $zds2, $zds3);

        $subtotal  = $price * $qty;
        $afterZds1 = $subtotal * (1 - $zds1 / 100);
        $afterZds2 = $afterZds1 * (1 - $zds2 / 100);
        $afterZds3 = $afterZds2 * (1 - $zds3 / 100);
        $zlpmTotal = $zlpm * $qty;
        $net       = max(0, $afterZds3 - $zlpmTotal);

        $this->editItems[] = [
            'id'                   => null,
            'product_id'           => $productId,
            'material_code'        => $this->edit_material_code,
            'material_description' => $this->edit_description,
            'unit_of_measure'      => $this->edit_uom,
            'quantity'             => $qty,
            'unit_price'           => $price,
            'discount_zds1'        => $zds1,
            'discount_zds2'        => $zds2,
            'discount_zds3'        => $zds3,
            'discount_zlpm'        => $zlpm,
            'discount_zlpm_total'  => round($zlpmTotal, 2),
            'combined_disc_pct'    => $combinedDiscPct,
            'net_price'            => round($net, 2),
            'total_amount'         => round($net, 2),
            'max_discount_pct'     => $this->edit_discount_record['max_value_pct'] ?? 0,
            'source'               => 'manual', // genuinely new item — no prior value exists
            'scrap_metadata'       => null,
        ];

        $this->resetEditItemForm();
    }

    /**
     * Get combined discount percentage using stored function
     */
    private function getCombinedDiscountPct(float $zds1, float $zds2, float $zds3): float
    {
        try {
            $result = DB::selectOne('SELECT fn_combined_disc_pct(?, ?, ?) as combined', [
                $zds1, $zds2, $zds3
            ]);
            return (float)($result->combined ?? 0);
        } catch (\Exception $e) {
            $factor = (1 - $zds1/100) * (1 - $zds2/100) * (1 - $zds3/100);
            return round((1 - $factor) * 100, 4);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ROW MATERIAL SEARCH
    // ─────────────────────────────────────────────────────────────────────────

    public function updatedEditItems($value, $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $idx   = (int)$parts[0];
            $field = $parts[1];
            if (in_array($field, ['quantity', 'unit_price', 'discount_zds1', 'discount_zds2', 'discount_zds3', 'discount_zlpm'])) {
                $this->recalcRow($idx);
            }
        }
    }

    public function searchRowMaterial(int $idx, string $search): void
    {
        $search = trim($search);
        if (strlen($search) < 2) {
            $this->rowSuggestions[$idx]    = [];
            $this->showRowSuggestions[$idx] = false;
            return;
        }
        $this->rowSuggestions[$idx] = Product::where('is_active', true)
            ->where(fn($q) => $q
                ->where('material_code', 'like', "%{$search}%")
                ->orWhere('material_description', 'like', "%{$search}%"))
            ->limit(10)
            ->get(['material_code', 'material_description', 'unit_of_measure', 'brand'])
            ->toArray();
        $this->showRowSuggestions[$idx] = count($this->rowSuggestions[$idx]) > 0;
    }

    public function selectRowMaterial(int $idx, string $materialCode): void
    {
        $product = Product::where('material_code', $materialCode)->first();
        if (!$product) return;

        $duplicate = collect($this->editItems)
            ->filter(fn($row, $i) => $i !== $idx && (int)($row['product_id'] ?? 0) === (int)$product->id)
            ->isNotEmpty();

        if ($duplicate) {
            $this->addError('editItems.' . $idx . '.material_code', 'This material already exists in another row.');
            $this->rowSuggestions[$idx] = [];
            $this->showRowSuggestions[$idx] = false;
            return;
        }

        $this->resetErrorBag('editItems.' . $idx . '.material_code');

        $pillarNumber = $this->bookingPillarNumber();

        $pillarModel = Pillar::where('pillar_number', (string)$pillarNumber)->first();
        $price = $pillarModel ? ProductPrice::where('product_id', $product->id)
            ->where('pillar_id', $pillarModel->id)
            ->where('is_active', true)
            ->first() : null;

        $discount = $this->findDiscountWithSP($materialCode, (int)$pillarNumber);

        $this->editItems[$idx]['product_id']           = $product->id;
        $this->editItems[$idx]['material_code']        = $product->material_code;
        $this->editItems[$idx]['material_description'] = $product->material_description;
        $this->editItems[$idx]['unit_of_measure']      = $product->unit_of_measure;
        $this->editItems[$idx]['unit_price']           = $price?->unit_price ?? 0;
        $this->editItems[$idx]['discount_zds1']        = $this->pctForInput($price?->discount_zds1_max ?? 0);
        $this->editItems[$idx]['discount_zds2']        = $this->pctForInput($price?->discount_zds2_max ?? 0);
        $this->editItems[$idx]['discount_zds3']        = $this->pctForInput($price?->discount_zds3_max ?? 0);
        $this->editItems[$idx]['discount_zlpm']        = 0;
        $this->editItems[$idx]['max_discount_pct']     = $this->pctAsDecimal($discount?->max_value_pct ?? 0);

        $this->recalcRow($idx);
        $this->rowSuggestions[$idx]    = [];
        $this->showRowSuggestions[$idx] = false;
    }
    // ─────────────────────────────────────────────────────────────────────────
    // SAVE EDIT
    // ─────────────────────────────────────────────────────────────────────────

    public function saveEdit(): void
    {
        $doWasDeleted = empty($this->booking->do_number);

        if ($doWasDeleted && empty($this->editItems)) {
            $this->addError('editItems', 'At least one item is required.');
            return;
        }

        foreach ($this->editItems as $idx => $item) {
            $rawMaxDisc = (float)($item['max_discount_pct'] ?? 0);
            $cap        = $rawMaxDisc > 0 ? $rawMaxDisc * 100 : self::MAX_DISCOUNT_PCT;

            $combined = (float)($item['discount_zds1'] ?? 0)
                    + (float)($item['discount_zds2'] ?? 0)
                    + (float)($item['discount_zds3'] ?? 0);

            if ($combined > $cap) {
                $this->addError('editItems', 'Row ' . ($idx + 1) . ' exceeds the maximum allowed discount of ' . round($cap, 2) . '%.');
                return;
            }
        }

        $beforeItems = $this->booking->items->map(fn($i) => [
            'product_id' => $i->product_id,
            'material_code' => $i->product?->material_code,
            'quantity'      => $i->quantity,
            'unit_price'    => $i->unit_price,
            'net_price'     => $i->net_price,
        ])->toArray();

        DB::transaction(function () use ($beforeItems, $doWasDeleted) {

            $soldToCustomer = \App\Models\Customer::where('bp_code', $this->editSoldTo ?: $this->booking->sold_to)->first();
            $shipToCustomer = \App\Models\Customer::where('bp_code', $this->editShipTo ?: $this->booking->ship_to)->first();
            $pillarValue = $this->editPillar ?: $this->booking->pillar;
            $pillarId = \App\Models\Pillar::where('pillar_key', $pillarValue)
                ->orWhere('pillar_number', (string)$pillarValue)
                ->value('id') ?: $this->booking->pillar_id;

            $updateData = [
                'customer_id'          => $soldToCustomer?->id ?: $this->booking->customer_id,
                'sold_to'              => $this->editSoldTo ?: $this->booking->sold_to,
                'sold_to_name'         => $this->editSoldToName ?: ($soldToCustomer?->name ?: $this->booking->sold_to_name),
                'ship_to_customer_id'  => $shipToCustomer?->id ?: ($this->editShipToCustomerId ?: $this->booking->ship_to_customer_id),
                'ship_to'              => $this->editShipTo ?: $this->booking->ship_to,
                'ship_to_name'         => $this->editShipToName ?: ($shipToCustomer?->name ?: $this->booking->ship_to_name),
                'pillar_id'            => $pillarId,
                'pillar'               => $pillarValue,
                'notes'                => $this->editNotes,
                'status'               => Booking::STATUS_BOOKED,
            ];

            /*
            |--------------------------------------------------------------------------
            | If DO still exists:
            | Only update booking details.
            | Do NOT edit items.
            | Do NOT generate new DO.
            |--------------------------------------------------------------------------
            */
            if (!$doWasDeleted) {
                $this->booking->update($updateData);

                AuditLog::booking(
                    bookingId: $this->booking->id,
                    action: 'edit_booking_details',
                    description: "Booking {$this->booking->so_number} details updated. DO was kept: {$this->booking->do_number}",
                    oldValues: [
                        'ship_to_customer_id' => $this->booking->getOriginal('ship_to_customer_id'),
                        'notes'   => $this->booking->getOriginal('notes'),
                        'do_number' => $this->booking->do_number,
                    ],
                    newValues: [
                        'ship_to_customer_id' => $updateData['ship_to_customer_id'],
                        'notes'   => $updateData['notes'],
                        'do_number' => $this->booking->do_number,
                    ]
                );

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | If DO was deleted:
            | Items can be edited.
            | Generate new DO.
            |--------------------------------------------------------------------------
            */
            $date  = now()->format('Ymd');
            $seq   = Booking::query()->count() + 1;
            $newDo = 'DO' . $date . str_pad($seq, 6, '0', STR_PAD_LEFT);

            $updateData['do_number'] = $newDo;

            $this->booking->update($updateData);

            $this->booking->items()->delete();

            foreach ($this->editItems as $i => $item) {
                DB::statement('CALL sp_upsert_booking_item(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_item_id)', [
                    $this->booking->id,
                    str_pad(($i + 1) * 10, 6, '0', STR_PAD_LEFT),
                    $item['product_id'],
                    (float)($item['quantity'] ?? 0),
                    (float)($item['unit_price'] ?? 0),
                    (float)($item['discount_zds1'] ?? 0),
                    (float)($item['discount_zds2'] ?? 0),
                    (float)($item['discount_zds3'] ?? 0),
                    (float)($item['discount_zlpm'] ?? 0),
                    $this->booking->storage_location,
                    $item['source'] ?? 'manual',
                    $item['scrap_metadata'] ?? null,
                ]);
            }

            AuditLog::booking(
                bookingId: $this->booking->id,
                action: 'edit_booking_items',
                description: "Booking {$this->booking->so_number} items updated. New DO generated: {$newDo}",
                oldValues: [
                    'items' => $beforeItems,
                    'do_number' => null,
                ],
                newValues: [
                    'items' => $this->editItems,
                    'do_number' => $newDo,
                ]
            );
        });

        $this->booking->refresh();
        $this->booking->load(['creator:id,name', 'customer:id,bp_code,name,address']);
        $this->booking->setRelation('items', $this->loadItemsWithProduct($this->booking->id));
        $this->refreshCustomerAddresses();

        $this->editMode = false;

        session()->flash(
            'success',
            empty($this->booking->do_number)
                ? 'Booking updated.'
                : 'Booking saved successfully.'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function bookingPillarNumber(): string
    {
        $pillar = $this->editPillar ?: $this->booking->pillar;

        return match ((string)$pillar) {
            '10', 'new_market_10'  => '10',
            '20', 'gentrade_20'    => '20',
            '30', 'industrial_30'  => '30',
            '70', 'new_market_70'  => '70',
            '80', 'web_sales_80'   => '80',
            default                => (string)($this->booking->pillar_number ?? '20'),
        };
    }

    private function resetEditItemForm(): void
    {
        $this->edit_material_search  = '';
        $this->edit_material_code    = '';
        $this->edit_description      = '';
        $this->edit_qty              = '1';
        $this->edit_uom              = 'PC';
        $this->edit_cbk_price        = 0;
        $this->edit_unit_price       = '0';
        $this->edit_zds1             = '0';
        $this->edit_zds2             = '0';
        $this->edit_zds3             = '0';
        $this->edit_zlpm             = '0';
        $this->edit_net_price        = 0;
        $this->edit_total_preview    = 0;
        $this->edit_discount_record  = null;
        $this->edit_show_mat_suggest = false;
        $this->edit_mat_suggestions  = [];
        $this->edit_show_conditions  = false;
    }

    public function completeBooking()
    {
        abort_unless(Auth::user()->isDpc(), 403);
        
        DB::statement('CALL sp_complete_booking(?, ?)', [
            $this->booking->id,
            Auth::id()
        ]);
        
        $this->booking->refresh();
        session()->flash('success', 'Booking completed successfully.');
    }

    /**
     * Load booking detail using v_booking_detail view
     */
    private function loadBookingDetail(int $bookingId): ?object
    {
        try {
            return DB::table('v_booking_detail')
                ->where('id', $bookingId)
                ->first();
        } catch (\Exception $e) {
            return null;
        }
    }


    // ─────────────────────────────────────────────────────────────────────────
    // RENDER
    // ─────────────────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.booking.booking-show', [
            'statusColors' => [
                'pending'    => ['bg' => '#FFFBEB', 'color' => '#92400E'],
                'booked'     => ['bg' => '#EFF6FF', 'color' => '#1E40AF'],
                'picklisted' => ['bg' => '#F0FDF4', 'color' => '#166534'],
                'completed'  => ['bg' => '#F0FDF4', 'color' => '#166534'],
                'cancelled'  => ['bg' => '#FEF2F2', 'color' => '#B91C1C'],
            ],
            'canComplete' => Auth::user()?->isDpc() && 
                in_array($this->booking->status, [Booking::STATUS_PICKLISTED, Booking::STATUS_IN_QUEUE]),
            'canDeleteDO' => Auth::user()?->isDpc() && in_array($this->booking->status, [
                Booking::STATUS_PICKLISTED,
                Booking::STATUS_IN_QUEUE,
                Booking::STATUS_BOOKED,
            ]),
            'canEdit' => Auth::user()?->isSalesAdmin()
                && $this->booking->status === Booking::STATUS_BOOKED
                && !$this->booking->picklists()->where('status', '!=', 'cancelled')->exists(),
        ])->layout('layouts.app', ['title' => 'Booking Details – ' . $this->booking->so_number]);
    }
}