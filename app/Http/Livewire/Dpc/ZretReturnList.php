<?php

namespace App\Http\Livewire\Dpc;

use App\Models\Booking;
use App\Models\DeliveryDocument;
use App\Models\ZretReturn;
use App\Services\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ZretReturnList extends Component
{
    use WithPagination;

    public string $tab = 'filed';
    public string $search = '';
    public int $perPage = 10;

    public bool $showReturnModal = false;
    public int $formStep = 1;
    public string $referenceType = 'DR';
    public string $referenceNumber = '';
    public ?int $selectedBookingId = null;
    public array $documentSummary = [];
    public array $items = [];
    public string $pullOutReasonId = '';
    public string $returnDate = '';
    public string $customerNotes = '';
    public string $internalNotes = '';

    public bool $showPoaModal = false;
    public ?int $selectedZretId = null;
    public array $selectedZret = [];
    public string $scheduledPulloutDate = '';

    protected $queryString = [
        'tab' => ['except' => 'filed'],
        'search' => ['except' => ''],
        'perPage' => ['except' => 10],
    ];

    public function mount(): void
    {
        $this->returnDate = now()->toDateString();

        if (request()->routeIs('zret.create')) {
            $this->showReturnModal = true;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        if (!in_array($tab, ['filed', 'poa_created', 'received'], true)) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->perPage = 10;
        $this->resetPage();
    }

    public function openReturnModal(): void
    {
        $this->resetReturnForm();
        $this->showReturnModal = true;
    }

    public function closeReturnModal(): void
    {
        $this->showReturnModal = false;
        $this->resetReturnForm();
    }

    private function resetReturnForm(): void
    {
        $this->formStep = 1;
        $this->referenceType = 'DR';
        $this->referenceNumber = '';
        $this->selectedBookingId = null;
        $this->documentSummary = [];
        $this->items = [];
        $this->pullOutReasonId = '';
        $this->returnDate = now()->toDateString();
        $this->customerNotes = '';
        $this->internalNotes = '';
        $this->resetValidation();
    }

    public function chooseReferenceType(string $type): void
    {
        if (!in_array($type, ['DR', 'SI'], true)) {
            return;
        }

        $this->referenceType = $type;
        $this->referenceNumber = '';
        $this->selectedBookingId = null;
        $this->documentSummary = [];
        $this->items = [];
        $this->resetValidation('referenceNumber');
    }

    public function lookupReference(): void
    {
        $this->validate([
            'referenceType' => 'required|in:DR,SI',
            'referenceNumber' => 'required|string|max:100',
        ]);

        $reference = trim($this->referenceNumber);
        $bookingId = $this->findBookingId($this->referenceType, $reference);

        if (!$bookingId) {
            throw ValidationException::withMessages([
                'referenceNumber' => "No completed {$this->referenceType} was found for {$reference}.",
            ]);
        }

        $booking = Booking::with(['customer', 'shipToCustomer', 'pillarRef'])->find($bookingId);

        if (!$booking || $booking->status !== Booking::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'referenceNumber' => 'The document exists, but its sales transaction is not completed yet.',
            ]);
        }

        $returned = DB::table('tbl_zret_return_items as item')
            ->join('tbl_zret_returns as zret', 'zret.id', '=', 'item.zret_return_id')
            ->where('zret.status', '!=', ZretReturn::STATUS_CANCELLED)
            ->selectRaw('item.booking_item_id, SUM(item.return_quantity) as returned_quantity')
            ->groupBy('item.booking_item_id');

        $items = DB::table('tbl_booking_items as item')
            ->join('tbl_products as product', 'product.id', '=', 'item.product_id')
            ->leftJoinSub($returned, 'returned', 'returned.booking_item_id', '=', 'item.id')
            ->where('item.booking_id', $booking->id)
            ->orderBy('item.item_number')
            ->select([
                'item.id as booking_item_id',
                'item.item_number',
                'item.product_id',
                'item.quantity as original_quantity',
                'item.unit_price',
                'item.total_amount',
                'product.material_code',
                'product.material_description',
                'product.unit_of_measure',
                DB::raw('COALESCE(returned.returned_quantity, 0) as returned_quantity'),
            ])
            ->get()
            ->map(function ($item) {
                $available = max(0, (float) $item->original_quantity - (float) $item->returned_quantity);
                $creditUnitValue = (float) $item->original_quantity > 0
                    ? (float) $item->total_amount / (float) $item->original_quantity
                    : 0;

                return [
                    'booking_item_id' => (int) $item->booking_item_id,
                    'item_number' => $item->item_number,
                    'product_id' => (int) $item->product_id,
                    'material_code' => $item->material_code,
                    'material_description' => $item->material_description,
                    'unit_of_measure' => $item->unit_of_measure,
                    'original_quantity' => (float) $item->original_quantity,
                    'returned_quantity' => (float) $item->returned_quantity,
                    'available_quantity' => $available,
                    'return_quantity' => 0,
                    'unit_price' => (float) $item->unit_price,
                    'credit_unit_value' => $creditUnitValue,
                    'remarks' => '',
                ];
            })
            ->filter(fn($item) => $item['available_quantity'] > 0)
            ->values()
            ->all();

        if (empty($items)) {
            throw ValidationException::withMessages([
                'referenceNumber' => 'All quantities on this transaction have already been filed for return.',
            ]);
        }

        $this->selectedBookingId = $booking->id;
        $this->documentSummary = [
            'so_number' => $booking->so_number,
            'do_number' => $booking->do_number,
            'customer_name' => $booking->customer?->name ?: 'N/A',
            'bp_code' => $booking->customer?->bp_code,
            'ship_to_name' => $booking->shipToCustomer?->name ?: $booking->customer?->name,
            'pillar' => $booking->pillarRef?->pillar_name ?: $booking->pillarRef?->pillar_key,
            'completed_at' => optional($booking->completed_at)->format('M d, Y'),
        ];
        $this->items = $items;
        $this->formStep = 2;
        $this->resetValidation();
    }

    private function findBookingId(string $type, string $reference): ?int
    {
        $bookingColumn = $type === 'DR' ? 'do_number' : 'so_number';
        $documentType = $type === 'DR'
            ? DeliveryDocument::TYPE_DR
            : DeliveryDocument::TYPE_DELIVERABLE;

        $bookingId = DB::table('tbl_bookings')
            ->where($bookingColumn, $reference)
            ->value('id');

        if (!$bookingId) {
            $bookingId = DB::table('tbl_delivery_documents')
                ->where('type', $documentType)
                ->where(function ($query) use ($reference, $bookingColumn) {
                    $query->where('document_number', $reference)
                        ->orWhere($bookingColumn, $reference);
                })
                ->orderByDesc('id')
                ->value('booking_id');
        }

        return $bookingId ? (int) $bookingId : null;
    }

    public function useFullAvailableQuantity(int $index): void
    {
        if (!isset($this->items[$index])) {
            return;
        }

        $this->items[$index]['return_quantity'] = $this->items[$index]['available_quantity'];
    }

    public function clearItemQuantity(int $index): void
    {
        if (isset($this->items[$index])) {
            $this->items[$index]['return_quantity'] = 0;
        }
    }

    public function continueToDetails(): void
    {
        $this->validateItemQuantities();
        $this->formStep = 3;
    }

    public function backToStep(int $step): void
    {
        if ($step >= 1 && $step < $this->formStep) {
            $this->formStep = $step;
            $this->resetValidation();
        }
    }

    private function validateItemQuantities(): void
    {
        $selected = collect($this->items)
            ->filter(fn($item) => (float) ($item['return_quantity'] ?? 0) > 0);

        if ($selected->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Enter a return quantity for at least one item.',
            ]);
        }

        foreach ($this->items as $index => $item) {
            $quantity = (float) ($item['return_quantity'] ?? 0);
            $available = (float) ($item['available_quantity'] ?? 0);

            if ($quantity < 0 || $quantity > $available) {
                throw ValidationException::withMessages([
                    "items.{$index}.return_quantity" => "Return quantity must be between 0 and {$available}.",
                ]);
            }
        }
    }

    public function fileReturn(): void
    {
        $this->validateItemQuantities();
        $this->validate([
            'selectedBookingId' => 'required|integer|exists:tbl_bookings,id',
            'referenceType' => 'required|in:DR,SI',
            'referenceNumber' => 'required|string|max:100',
            'pullOutReasonId' => 'required|integer|exists:tbl_pull_out_reasons,id',
            'returnDate' => 'required|date|before_or_equal:today',
            'customerNotes' => 'nullable|string|max:2000',
            'internalNotes' => 'nullable|string|max:2000',
            'items.*.remarks' => 'nullable|string|max:500',
        ]);

        $selectedItems = collect($this->items)
            ->filter(fn($item) => (float) ($item['return_quantity'] ?? 0) > 0)
            ->values();

        [$zretId, $zretNumber] = DB::transaction(function () use ($selectedItems) {
            $booking = DB::table('tbl_bookings')
                ->where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->first();

            if (!$booking || $booking->status !== Booking::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'referenceNumber' => 'The source transaction is no longer eligible for return.',
                ]);
            }

            $bookingItemIds = $selectedItems->pluck('booking_item_id')->all();
            $bookingItems = DB::table('tbl_booking_items')
                ->where('booking_id', $booking->id)
                ->whereIn('id', $bookingItemIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $alreadyReturned = DB::table('tbl_zret_return_items as item')
                ->join('tbl_zret_returns as zret', 'zret.id', '=', 'item.zret_return_id')
                ->where('zret.status', '!=', ZretReturn::STATUS_CANCELLED)
                ->whereIn('item.booking_item_id', $bookingItemIds)
                ->selectRaw('item.booking_item_id, SUM(item.return_quantity) as quantity')
                ->groupBy('item.booking_item_id')
                ->get()
                ->pluck('quantity', 'booking_item_id');

            foreach ($selectedItems as $item) {
                $source = $bookingItems->get($item['booking_item_id']);
                $available = $source
                    ? max(0, (float) $source->quantity - (float) ($alreadyReturned[$source->id] ?? 0))
                    : 0;

                if (!$source || (float) $item['return_quantity'] > $available) {
                    throw ValidationException::withMessages([
                        'items' => 'Available quantities changed. Search the DR/SI again before filing.',
                    ]);
                }
            }

            $zretNumber = $this->nextZretNumber();
            $now = now();
            $zretId = DB::table('tbl_zret_returns')->insertGetId([
                'zret_number' => $zretNumber,
                'booking_id' => $booking->id,
                'reference_type' => $this->referenceType,
                'reference_number' => trim($this->referenceNumber),
                'pull_out_reason_id' => (int) $this->pullOutReasonId,
                'status' => ZretReturn::STATUS_FILED,
                'return_date' => $this->returnDate,
                'customer_notes' => trim($this->customerNotes) ?: null,
                'internal_notes' => trim($this->internalNotes) ?: null,
                'created_by' => Auth::id(),
                'filed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $rows = [];
            foreach ($selectedItems as $item) {
                $source = $bookingItems->get($item['booking_item_id']);
                $creditUnitValue = (float) $source->quantity > 0
                    ? (float) $source->total_amount / (float) $source->quantity
                    : 0;

                $rows[] = [
                    'zret_return_id' => $zretId,
                    'booking_item_id' => $source->id,
                    'product_id' => $source->product_id,
                    'original_quantity' => $source->quantity,
                    'return_quantity' => (float) $item['return_quantity'],
                    'unit_price' => $source->unit_price,
                    'total_amount' => round($creditUnitValue * (float) $item['return_quantity'], 2),
                    'remarks' => trim($item['remarks'] ?? '') ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('tbl_zret_return_items')->insert($rows);

            return [(int) $zretId, $zretNumber];
        });

        AuditLog::write(
            module: 'zret',
            bookingId: $this->selectedBookingId,
            picklistId: null,
            action: 'file_zret_return',
            description: "ZRET {$zretNumber} filed from {$this->referenceType} {$this->referenceNumber}.",
            newValues: ['zret_number' => $zretNumber, 'item_count' => $selectedItems->count()],
            loggableType: ZretReturn::class,
            loggableId: $zretId,
        );

        $this->closeReturnModal();
        $this->tab = 'filed';
        $this->resetPage();
        session()->flash('success', "ZRET {$zretNumber} was filed. Create its POA when pullout scheduling is ready.");
    }

    private function nextZretNumber(): string
    {
        $prefix = 'ZRET' . now()->format('Ymd');
        $last = DB::table('tbl_zret_returns')
            ->where('zret_number', 'like', "{$prefix}%")
            ->orderByDesc('zret_number')
            ->lockForUpdate()
            ->value('zret_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function openPoaModal(int $zretId): void
    {
        $record = $this->baseQuery()->where('zret.id', $zretId)->first();
        abort_if(!$record, 404);

        if ($record->poa_id) {
            session()->flash('error', 'A POA already exists for this ZRET.');
            return;
        }

        $this->selectedZretId = $zretId;
        $this->selectedZret = (array) $record;
        $this->scheduledPulloutDate = '';
        $this->showPoaModal = true;
        $this->resetValidation();
    }

    public function closePoaModal(): void
    {
        $this->showPoaModal = false;
        $this->selectedZretId = null;
        $this->selectedZret = [];
        $this->scheduledPulloutDate = '';
        $this->resetValidation();
    }

    public function createPoa(): void
    {
        $this->validate([
            'selectedZretId' => 'required|integer|exists:tbl_zret_returns,id',
            'scheduledPulloutDate' => 'nullable|date|after_or_equal:today',
        ]);

        [$poaId, $poaNumber, $bookingId] = DB::transaction(function () {
            $zret = DB::table('tbl_zret_returns')
                ->where('id', $this->selectedZretId)
                ->lockForUpdate()
                ->first();

            if (!$zret || $zret->status !== ZretReturn::STATUS_FILED) {
                throw ValidationException::withMessages([
                    'selectedZretId' => 'This ZRET is no longer available for POA creation.',
                ]);
            }

            if (DB::table('tbl_poa')->where('zret_return_id', $zret->id)->exists()) {
                throw ValidationException::withMessages([
                    'selectedZretId' => 'A POA was already created for this ZRET.',
                ]);
            }

            $items = DB::table('tbl_zret_return_items')
                ->where('zret_return_id', $zret->id)
                ->lockForUpdate()
                ->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['selectedZretId' => 'This ZRET has no return items.']);
            }

            $now = now();
            $poaNumber = $this->nextPoaNumber();
            $poaId = DB::table('tbl_poa')->insertGetId([
                'poa_number' => $poaNumber,
                'poa_type' => 'zret_return',
                'booking_id' => $zret->booking_id,
                'replacement_id' => null,
                'zret_return_id' => $zret->id,
                'pull_out_reason_id' => $zret->pull_out_reason_id,
                'status' => 'draft',
                'scheduled_pullout_date' => $this->scheduledPulloutDate ?: null,
                'is_active' => true,
                'created_by' => Auth::id(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('tbl_poa_items')->insert($items->map(fn($item) => [
                'poa_id' => $poaId,
                'product_id' => $item->product_id,
                'quantity' => $item->return_quantity,
                'remarks' => $item->remarks,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());

            DB::table('tbl_zret_returns')->where('id', $zret->id)->update([
                'status' => ZretReturn::STATUS_POA_CREATED,
                'updated_at' => $now,
            ]);

            return [(int) $poaId, $poaNumber, (int) $zret->booking_id];
        });

        AuditLog::write(
            module: 'poa',
            bookingId: $bookingId,
            picklistId: null,
            action: 'create_zret_poa',
            description: "POA {$poaNumber} created from {$this->selectedZret['zret_number']}.",
            newValues: ['poa_number' => $poaNumber, 'zret_return_id' => $this->selectedZretId],
            loggableType: 'App\\Models\\ZretReturn',
            loggableId: $this->selectedZretId,
        );

        $this->closePoaModal();
        $this->tab = 'poa_created';
        $this->resetPage();
        session()->flash('success', "POA {$poaNumber} was created and is now available to the warehouse GRS queue.");
        $this->dispatchBrowserEvent('open-poa-print', ['url' => route('poa.print', $poaId)]);
    }

    private function nextPoaNumber(): string
    {
        $prefix = 'POA' . now()->format('Ymd');
        $last = DB::table('tbl_poa')
            ->where('poa_number', 'like', "{$prefix}%")
            ->orderByDesc('poa_number')
            ->lockForUpdate()
            ->value('poa_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    private function baseQuery()
    {
        $itemTotals = DB::table('tbl_zret_return_items')
            ->selectRaw('zret_return_id, COUNT(*) as item_count, SUM(return_quantity) as return_quantity, SUM(total_amount) as return_value')
            ->groupBy('zret_return_id');

        return DB::table('tbl_zret_returns as zret')
            ->join('tbl_bookings as booking', 'booking.id', '=', 'zret.booking_id')
            ->leftJoin('tbl_customers as customer', 'customer.id', '=', 'booking.customer_id')
            ->leftJoin('tbl_users as filed_by', 'filed_by.id', '=', 'zret.created_by')
            ->leftJoin('tbl_users as assignee', 'assignee.id', '=', 'zret.assigned_to')
            ->leftJoin('tbl_pull_out_reasons as reason', 'reason.id', '=', 'zret.pull_out_reason_id')
            ->leftJoin('tbl_poa as poa', 'poa.zret_return_id', '=', 'zret.id')
            ->leftJoin('tbl_goods_return_slips as grs', 'grs.poa_id', '=', 'poa.id')
            ->leftJoin('tbl_credit_memos as credit_memo', 'credit_memo.zret_return_id', '=', 'zret.id')
            ->leftJoinSub($itemTotals, 'totals', 'totals.zret_return_id', '=', 'zret.id')
            ->select([
                'zret.*',
                'booking.so_number',
                'booking.do_number',
                'customer.name as customer_name',
                'customer.bp_code',
                'filed_by.name as filed_by_name',
                'assignee.name as assigned_to_name',
                'reason.pull_out_reason_code',
                'reason.description as reason_description',
                'poa.id as poa_id',
                'poa.poa_number',
                'poa.scheduled_pullout_date',
                'poa.actual_pullout_at',
                'grs.id as grs_id',
                'grs.grs_number',
                'grs.status as grs_status',
                'grs.completed_at as grs_completed_at',
                'grs.receipt_outcome',
                'credit_memo.id as credit_memo_id',
                'credit_memo.credit_memo_number',
                'credit_memo.status as credit_memo_status',
                'totals.item_count',
                'totals.return_quantity',
                'totals.return_value',
            ]);
    }

    private function applyTab($query, string $tab)
    {
        return match ($tab) {
            'poa_created' => $query->where('zret.status', ZretReturn::STATUS_POA_CREATED),
            'received' => $query->where('zret.status', ZretReturn::STATUS_RECEIVED),
            default => $query->where('zret.status', ZretReturn::STATUS_FILED),
        };
    }

    private function applySearch($query)
    {
        $search = trim($this->search);

        return $query->when($search, function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner->where('zret.zret_number', 'like', "%{$search}%")
                    ->orWhere('zret.reference_number', 'like', "%{$search}%")
                    ->orWhere('booking.so_number', 'like', "%{$search}%")
                    ->orWhere('booking.do_number', 'like', "%{$search}%")
                    ->orWhere('customer.name', 'like', "%{$search}%")
                    ->orWhere('filed_by.name', 'like', "%{$search}%")
                    ->orWhere('assignee.name', 'like', "%{$search}%")
                    ->orWhere('poa.poa_number', 'like', "%{$search}%")
                    ->orWhere('grs.grs_number', 'like', "%{$search}%")
                    ->orWhere('credit_memo.credit_memo_number', 'like', "%{$search}%");
            });
        });
    }

    public function render()
    {
        $records = $this->applySearch($this->applyTab($this->baseQuery(), $this->tab))
            ->orderByDesc('zret.updated_at')
            ->paginate($this->perPage);

        $statusCounts = DB::table('tbl_zret_returns')
            ->whereIn('status', [
                ZretReturn::STATUS_FILED,
                ZretReturn::STATUS_POA_CREATED,
                ZretReturn::STATUS_RECEIVED,
            ])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'filed' => (int) ($statusCounts[ZretReturn::STATUS_FILED] ?? 0),
            'poa_created' => (int) ($statusCounts[ZretReturn::STATUS_POA_CREATED] ?? 0),
            'received' => (int) ($statusCounts[ZretReturn::STATUS_RECEIVED] ?? 0),
        ];

        $reasons = Cache::remember('pull_out_reasons.active', 3600, fn() => DB::table('tbl_pull_out_reasons')
            ->where('is_active', true)
            ->orderBy('description')
            ->get());

        return view('livewire.dpc.zret-return-list', compact('records', 'counts', 'reasons'))
            ->layout('layouts.app', ['title' => 'Customer Returns']);
    }
}
