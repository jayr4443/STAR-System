<?php

namespace App\Http\Livewire\Booking;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Pillar;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Cache;
class BookingList extends Component
{
    use WithPagination;

    public string $search        = '';
    public string $filterStatus  = '';
    public string $filterPillar  = '';
    public string $dateFrom      = '';
    public string $dateTo        = '';
    public int    $perPage       = 10;
    public string $sortField     = 'created_at';
    public string $sortDirection = 'desc';

    // View modal
    public ?int     $viewBookingId   = null;
    public ?Booking $viewBookingData = null;

    // Cancel modal (overall booking)
    public bool     $showCancelModal  = false;
    public ?int     $cancelBookingId  = null;
    public ?Booking $cancelBooking    = null;
    public string   $cancelRemarks   = '';

    // Delete DO modal (DPC only)
    public bool     $showDeleteDOModal  = false;
    public ?int     $deleteDOBookingId  = null;
    public ?Booking $deleteDOBooking    = null;
    public string   $deleteDORemarks   = '';

    // Edit booking modal (Sales Admin, after DO deleted)
    public bool     $showEditModal    = false;
    public ?int     $editBookingId    = null;
    public array    $editItems        = [];
    public string   $editSoldTo       = '';
    public string   $editSoldToName   = '';
    public string   $editShipTo       = '';
    public string   $editNotes        = '';

    public bool $showDeleteBookingModal = false;
    public ?int $deleteBookingId = null;
    public string $deleteBookingRemarks = '';

    public array $scrapRowsOpen = [];
    public array $scrapDetailsByBooking = [];
    // // Manual SO Entry
    // public string $manualSoNumber = '';
    // public string $manualDoNumber = '';
    // public string $manualPillar   = 'gentrade_20';
    // public string $manualSoldTo   = '';
    // public string $manualNotes    = '';

    protected $queryString = [
        'search'        => ['except' => ''],
        'filterStatus'  => ['except' => ''],
        'filterPillar'  => ['except' => ''],
        'dateFrom'      => ['except' => ''],
        'dateTo'        => ['except' => ''],
        'perPage'       => ['except' => 10],
        'sortField'     => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    protected array $sortableFields = [
        'so_number', 'do_number', 'pillar', 'sold_to',
        'status', 'created_at', 'updated_at',
    ];

    // protected $rules = [
    //     'manualSoNumber' => 'required|string|max:50',
    // ];

    public function mount(): void
    {
        $today = now()->toDateString();

        if ($this->dateFrom === '') {
            $this->dateFrom = $today;
        }
        if ($this->dateTo === '') {
            $this->dateTo = $today;
        }
    }

    public function updatedSearch():       void { $this->resetPage(); }
    public function updatedFilterStatus(): void { $this->resetPage(); }
    public function updatedFilterPillar(): void { $this->resetPage(); }
    public function updatedDateFrom():     void { $this->clampDates(); $this->resetPage(); }
    public function updatedDateTo():       void { $this->clampDates(); $this->resetPage(); }
    public function updatedPerPage():      void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $today = now()->toDateString();
        $this->search        = '';
        $this->filterStatus  = '';
        $this->filterPillar  = '';
        $this->dateFrom      = $today;
        $this->dateTo        = $today;
        $this->perPage       = 10;
        $this->sortField     = 'created_at';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function previousPage() { $page = $this->getPage(); if ($page > 1) $this->setPage($page - 1); }
    public function nextPage()     { $this->setPage($this->getPage() + 1); }
    public function gotoPage($page){ $this->setPage($page); }

    public function sortBy(string $field): void
    {
        if (!in_array($field, $this->sortableFields)) return;
        $this->sortDirection = ($this->sortField === $field && $this->sortDirection === 'asc')
            ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->resetPage();
    }

    private function clampDates(): void
    {
        $today = now()->toDateString();
        if ($this->dateFrom && $this->dateFrom > $today) $this->dateFrom = $today;
        if ($this->dateTo   && $this->dateTo   > $today) $this->dateTo   = $today;
        if ($this->dateFrom && $this->dateTo && $this->dateFrom > $this->dateTo) {
            $this->dateFrom = $this->dateTo;
        }
    }

    private function bookingsQuery()
    {
        $this->clampDates();
        $user   = Auth::user();
        $search = trim($this->search);

        return DB::table('v_booking_list')
            ->when($search, fn($q) =>
                $q->where(fn($sub) =>
                    $sub->where('so_number',    'like', "{$search}%")
                        ->orWhere('do_number',   'like', "{$search}%")
                        ->orWhere('sold_to',     'like', "{$search}%")
                        ->orWhere('sold_to_name','like', "{$search}%")
                )
            )
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterPillar, fn($q) => $q->where('pillar', $this->filterPillar))
            ->when($this->dateFrom, fn($q) =>
                $q->where('created_at', '>=', $this->dateFrom . ' 00:00:00')
            )
            ->when($this->dateTo, fn($q) =>
                $q->where('created_at', '<=', $this->dateTo . ' 23:59:59')
            )
            ->where('status', '<>', Booking::STATUS_COMPLETED)
            ->when(
                $user->isWarehouse() && !$user->isAdmin(),
                fn($q) => $q->whereIn('status', [Booking::STATUS_BOOKED, Booking::STATUS_IN_QUEUE])
            );
    }

    public function exportExcel()
    {
        $rows = $this->bookingsQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->get(['so_number','do_number','status','pillar','sold_to','sold_to_name','items_count','created_at'])
            ->map(fn($b) => [
                $b->so_number,
                $b->do_number,
                ucfirst(str_replace('_', ' ', $b->status)),
                $b->pillar,
                $b->sold_to,
                $b->sold_to_name,
                $b->items_count,
                optional(\Carbon\Carbon::parse($b->created_at))->format('Y-m-d H:i:s'),
            ]);

        $export = new class($rows) implements FromCollection, WithHeadings, ShouldAutoSize {
            public function __construct(private $rows) {}
            public function collection() { return $this->rows; }
            public function headings(): array {
                return ['SO Number','DO Number','Status','Pillar','Sold To','Sold To Name','Items','Created At'];
            }
        };

        return Excel::download($export, 'all-bookings-' . now()->format('Ymd-His') . '.xlsx');
    }

    // private function getBookingItemCount(int $bookingId): int
    // {
    //     try {
    //         $result = DB::selectOne('SELECT fn_booking_item_count(?) as item_count', [$bookingId]);
    //         return (int)($result->item_count ?? 0);
    //     } catch (\Exception $e) {
    //         return BookingItem::where('booking_id', $bookingId)->count();
    //     }
    // }

    private function getCombinedDiscountPct(float $zds1, float $zds2, float $zds3): float
    {
        try {
            $result = DB::selectOne('SELECT fn_combined_disc_pct(?, ?, ?) as combined', [$zds1, $zds2, $zds3]);
            return (float)($result->combined ?? 0);
        } catch (\Exception $e) {
            $factor = (1 - $zds1/100) * (1 - $zds2/100) * (1 - $zds3/100);
            return round((1 - $factor) * 100, 4);
        }
    }

    /**
     * Toggle the "SAP Scrap Details" dropdown for a booking row in All Bookings.
     * Lazily loads (and caches) the data on first expand via
     * sp_get_booking_scrap_details, which reads the normalized
     * tbl_booking_item_scrap_details table — not the raw JSON column.
     */
    public function toggleScrapRow(int $bookingId): void
    {
        if (in_array($bookingId, $this->scrapRowsOpen, true)) {
            $this->scrapRowsOpen = array_values(array_diff($this->scrapRowsOpen, [$bookingId]));
            return;
        }
    
        $this->scrapRowsOpen[] = $bookingId;
    
        if (!isset($this->scrapDetailsByBooking[$bookingId])) {
            $this->scrapDetailsByBooking[$bookingId] = $this->loadScrapDetailsForBooking($bookingId);
        }
    }
    
    /**
     * Group the flat rows returned by sp_get_booking_scrap_details into one
     * entry per booking item, each carrying its full set of original MB51
     * columns as an associative array — ready for the blade dropdown to loop.
     */
    private function loadScrapDetailsForBooking(int $bookingId): array
    {
        $rows = DB::select('CALL sp_get_booking_scrap_details(?)', [$bookingId]);
    
        $grouped = [];
    
        foreach ($rows as $row) {
            $itemId = $row->booking_item_id;
    
            if (!isset($grouped[$itemId])) {
                $grouped[$itemId] = [
                    'item_number'          => $row->item_number,
                    'material_code'        => $row->material_code,
                    'material_description' => $row->material_description,
                    'details'              => [],
                ];
            }
    
            $grouped[$itemId]['details'][$row->column_name] = $row->column_value;
        }
    
        return $grouped;
    }

    // ── VIEW BOOKING ──────────────────────────────────────────────────────────

    public function viewBooking(int $id): void
    {
        $this->viewBookingData = Booking::with([
            // Include product_id so the 'items.product' relationship resolves.
            // material_description/brand/unit_of_measure come from tbl_products via the accessor.
            'items:id,booking_id,product_id,item_number,quantity,unit_price,net_price,total_amount,discount_zds1,discount_zds2,discount_zds3',
            'items.product:id,material_code,material_description,brand,unit_of_measure',
            'creator:id,name',
        ])->findOrFail($id);

        $this->viewBookingData->item_count = $this->getBookingItemCount($id);

        if ($this->viewBookingData->relationLoaded('items')) {
            $this->viewBookingData->items->transform(function ($item) {
                $item->combined_disc_pct = $this->getCombinedDiscountPct(
                    (float)$item->discount_zds1,
                    (float)$item->discount_zds2,
                    (float)$item->discount_zds3
                );
                return $item;
            });
        }

        $this->viewBookingId = $id;
    }

    public function closeView(): void
    {
        $this->viewBookingId   = null;
        $this->viewBookingData = null;
    }

    // ── CANCEL OVERALL BOOKING ────────────────────────────────────────────────

    public function confirmCancel(int $id): void
    {
        $booking = Booking::find($id);
        if (!$booking) { session()->flash('error', 'Booking not found.'); return; }

        $this->cancelBooking   = $booking;
        $this->cancelBookingId = $id;
        $this->cancelRemarks   = '';
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelBooking   = null;
        $this->cancelBookingId = null;
        $this->cancelRemarks   = '';
    }

    public function cancelBooking(): void
    {
        if (empty(trim($this->cancelRemarks))) {
            $this->addError('cancelRemarks', 'Remarks are required to cancel a booking.');
            return;
        }

        try {
            $booking = Booking::findOrFail($this->cancelBookingId);

            $booking->update([
                'status'         => Booking::STATUS_CANCELLED,
                'cancelled_at'   => now(),
                'cancel_remarks' => trim($this->cancelRemarks),
                'cancelled_by'   => Auth::id(),
            ]);

            $this->closeCancelModal();
            $this->resetPage();

            session()->flash('success', 'Booking has been cancelled.');
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to cancel booking: ' . $e->getMessage());
        }
    }

    // ── DELETE DO ONLY ────────────────────────────────────────────────────────

    public function confirmDeleteDO(int $id): void
    {
        if (!Auth::user()?->isDpc() && !Auth::user()?->isAdmin()) {
            session()->flash('error', 'Unauthorized. Delete DO is for DPC only.');
            return;
        }

        $booking = Booking::with('picklists')->find($id);

        if (!$booking) {
            session()->flash('error', 'Booking not found.');
            return;
        }

        $this->deleteDOBooking   = $booking;
        $this->deleteDOBookingId = $id;
        $this->deleteDORemarks   = '';
        $this->showDeleteDOModal = true;
    }

    public function closeDeleteDOModal(): void
    {
        $this->showDeleteDOModal = false;
        $this->deleteDOBooking   = null;
        $this->deleteDOBookingId = null;
        $this->deleteDORemarks   = '';
    }

    public function deleteDO(): void
    {
        if (!Auth::user()?->isDpc() && !Auth::user()?->isAdmin()) {
            session()->flash('error', 'Unauthorized. Delete DO is for DPC only.');
            return;
        }

        if (empty(trim($this->deleteDORemarks))) {
            $this->addError('deleteDORemarks', 'Remarks are required to delete DO.');
            return;
        }

        try {
            $booking = Booking::findOrFail($this->deleteDOBookingId);

            $booking->update([
                'do_number'         => null,
                'status'            => Booking::STATUS_BOOKED,
                'deleted_at'        => now(),
                'delete_do_remarks' => trim($this->deleteDORemarks),
                'deleted_by'        => Auth::id(),
            ]);

            $this->closeDeleteDOModal();
            $this->resetPage();

            session()->flash('success', 'DO has been deleted. Booking reset to Booked.');
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to delete DO: ' . $e->getMessage());
        }
    }

    // ── EDIT BOOKING ──────────────────────────────────────────────────────────

    public function openEdit(int $id): void
    {
        $booking = Booking::with([
            // Eager-load the product so accessors resolve without N+1 queries.
            'items:id,booking_id,product_id,item_number,quantity,unit_price,total_amount',
            'items.product:id,material_code,material_description,brand,unit_of_measure'
        ])->find($id);

        if (!$booking) { session()->flash('error', 'Booking not found.'); return; }

        $this->editBookingId  = $id;
        $this->editSoldTo     = $booking->sold_to ?? '';
        $this->editSoldToName = $booking->sold_to_name ?? '';
        $this->editShipTo     = $booking->ship_to ?? '';
        $this->editNotes      = $booking->notes ?? '';

        // material_description and unit_of_measure come from the product
        $this->editItems = $booking->items->map(fn($item) => [
            'id'            => $item->id,
            'product_id'    => $item->product_id,
            'product_id' => $item->product_id,
            'material_code' => $item->product?->material_code,
            'quantity'      => $item->quantity ?? 0,
            'unit_price'    => $item->unit_price ?? 0,
            'total_amount'  => $item->total_amount ?? 0,
        ])->toArray();

        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editBookingId = null;
        $this->editItems     = [];
    }

public function updateEditItem(int $index, string $field, $value): void
{
    if (!isset($this->editItems[$index])) return;

    $this->editItems[$index][$field] = $value;

    if (in_array($field, ['quantity', 'unit_price'])) {
        $qty   = (float)($this->editItems[$index]['quantity']   ?? 0);
        $price = (float)($this->editItems[$index]['unit_price'] ?? 0);
        $this->editItems[$index]['total_amount'] = round($qty * $price, 2);
    }

    // When material_code changes, resolve description/UOM/product_id from tbl_products
    if ($field === 'material_code' && filled($value)) {
        $product = Product::where('material_code', $value)
            ->where('is_active', true)
            ->select('id', 'material_description', 'unit_of_measure')
            ->first();

        $this->editItems[$index]['product_id'] = $product?->id;
    }
}

    public function removeEditItem(int $index): void
    {
        array_splice($this->editItems, $index, 1);
        $this->editItems = array_values($this->editItems);
    }

    public function saveEdit(): void
    {
        try {
            DB::beginTransaction();

            $booking = Booking::find($this->editBookingId);
            if (!$booking) throw new \Exception('Booking not found.');

            $date        = now()->format('Ymd');
            $count       = Booking::query()->count() + 1;
            $newDoNumber = 'DO' . $date . str_pad($count, 6, '0', STR_PAD_LEFT);

            $booking->update([
                'customer_id'   => \App\Models\Customer::where('bp_code', $this->editSoldTo)->value('id'),
                'ship_to_customer_id' => \App\Models\Customer::where('bp_code', $this->editShipTo ?: $this->editSoldTo)->value('id'),
                'notes'        => $this->editNotes,
                'do_number'    => $newDoNumber,
                'status'       => Booking::STATUS_BOOKED,
            ]);

            foreach ($this->editItems as $itemData) {
                // Use product_id already resolved in editItems; re-query only as fallback
                $productId = $itemData['product_id']
                    ?? Product::where('material_code', $itemData['material_code'])
                        ->where('is_active', true)
                        ->value('id');

                BookingItem::where('id', $itemData['id'])->update([
                    'product_id'    => $productId,
                    'quantity'      => (float)$itemData['quantity'],
                    'unit_price'    => (float)$itemData['unit_price'],
                    'total_amount'  => (float)$itemData['total_amount'],
                ]);
            }

            AuditLog::booking(
                bookingId:   $booking->id,
                action:      'edit_booking',
                description: "Booking edited from list. New DO: {$newDoNumber}"
            );

            DB::commit();
            $this->closeEditModal();
            session()->flash('success', "Booking updated. New DO number: {$newDoNumber}");
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Failed to save: ' . $e->getMessage());
        }
    }

    private function canDeleteBooking(): bool
    {
        $role = Auth::user()?->role?->slug;

        return in_array($role, ['admin', 'dpc'], true);
    }

    public function confirmDeleteBooking(int $id): void
    {
        if (! $this->canDeleteBooking()) {
            abort(403);
        }

        $this->deleteBookingId = $id;
        $this->deleteBookingRemarks = '';
        $this->showDeleteBookingModal = true;
    }

    public function closeDeleteBookingModal(): void
    {
        $this->showDeleteBookingModal = false;
        $this->deleteBookingId = null;
        $this->deleteBookingRemarks = '';
    }

    public function deleteBooking(): void
    {
        if (! $this->canDeleteBooking()) {
            abort(403);
        }

        if (empty(trim($this->deleteBookingRemarks))) {
            $this->addError('deleteBookingRemarks', 'Remarks are required.');
            return;
        }

        try {
            DB::beginTransaction();

            $booking = Booking::find($this->deleteBookingId);

            if (! $booking) {
                throw new \Exception('Booking not found.');
            }

            try {
                AuditLog::booking(
                    bookingId: $booking->id,
                    action: 'delete_booking',
                    description: "Booking {$booking->so_number} deleted.",
                    remarks: trim($this->deleteBookingRemarks)
                );
            } catch (\Exception $logEx) {}

            $booking->delete();

            DB::commit();

            $this->closeDeleteBookingModal();
            $this->resetPage();

            session()->flash('success', 'Booking deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Failed: ' . $e->getMessage());
        }
    }

    // ── MANUAL SO ENTRY ───────────────────────────────────────────────────────

    // public function saveManualEntry(): void
    // {
    //     $this->validate();
    //     if (Booking::where('do_number', $this->manualSoNumber)->exists()) {
    //         session()->flash('error', 'Sales Order number already exists.');
    //         return;
    //     }
    //     Booking::create([
    //         'so_number'          => 'DR-' . now()->format('Ymd') . '-' . str_pad(Booking::query()->count() + 1, 6, '0', STR_PAD_LEFT),
    //         'do_number'          => $this->manualSoNumber,
    //         'sales_organization' => '1XXX',
    //         'pillar_id'          => \App\Models\Pillar::where('pillar_number', (string)$this->manualPillar)->orWhere('pillar_key', $this->manualPillar)->value('id'),
    //         'customer_id'        => \App\Models\Customer::where('bp_code', $this->manualSoldTo)->value('id'),
    //         'storage_location'   => '1001',
    //         'status'             => Booking::STATUS_PENDING,
    //         'notes'              => $this->manualNotes ?: null,
    //         'created_by'         => Auth::id(),
    //     ]);
    //     $this->manualSoNumber = '';
    //     $this->manualDoNumber = '';
    //     $this->manualSoldTo   = '';
    //     $this->manualNotes    = '';
    //     $this->dispatchBrowserEvent('close-manual-modal');
    //     session()->flash('success', 'Manual SO entry saved successfully.');
    //     $this->resetPage();
    // }

    // ── RENDER ────────────────────────────────────────────────────────────────

    public function render()
    {
        $bookings = $this->bookingsQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        $pillars = Cache::remember('active_pillars', 3600, function () {
            return Pillar::where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        });

        return view('livewire.booking.booking-list', [
            'bookings'        => $bookings,
            'viewBooking'     => $this->viewBookingData,
            'showCancelModal' => $this->showCancelModal,
            'cancelBooking'   => $this->cancelBooking,
            'showDeleteBookingModal' => $this->showDeleteBookingModal,
            'pillars'         => $pillars,
            'statusColors' => [
                'pending'    => ['bg' => '#FFFBEB', 'color' => '#92400E'],
                'booked'     => ['bg' => '#EFF6FF', 'color' => '#1E40AF'],
                'in_queue'   => ['bg' => '#F0FDF4', 'color' => '#166534'],
                'completed'  => ['bg' => '#F0FDF4', 'color' => '#166534'],
                'cancelled'  => ['bg' => '#FEF2F2', 'color' => '#B91C1C'],
            ],
            'statusOptions' => [
                Booking::STATUS_PENDING    => 'Pending',
                Booking::STATUS_BOOKED     => 'Booked',
                Booking::STATUS_PICKLISTED => 'Picklisted',
                Booking::STATUS_COMPLETED  => 'Completed',
                Booking::STATUS_CANCELLED  => 'Cancelled',
            ],
            'pillarOptions' => $pillars->pluck('pillar_name', 'pillar_key')->toArray(),
        ])->layout('layouts.app', ['title' => 'All Bookings']);
    }
}