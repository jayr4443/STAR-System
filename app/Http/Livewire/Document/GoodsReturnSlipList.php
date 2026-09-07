<?php

namespace App\Http\Livewire\Document;

use App\Models\GoodsReturnSlip;
use App\Services\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class GoodsReturnSlipList extends Component
{
    use WithPagination;

    public string $tab = 'awaiting';
    public string $search = '';
    public string $warehouseFilter = '';
    public int $perPage = 10;

    public bool $showReceivingModal = false;
    public ?int $selectedPoaId = null;
    public ?int $selectedGrsId = null;
    public array $selectedPoa = [];
    public array $items = [];

    public string $warehouse = 'Tambo Warehouse';
    public string $warehouseReference = '';
    public string $receivedBy = '';
    public string $receivedDate = '';
    public string $remarks = '';

    protected $queryString = [
        'tab' => ['except' => 'awaiting'],
        'search' => ['except' => ''],
        'warehouseFilter' => ['except' => ''],
        'perPage' => ['except' => 10],
    ];

    private const CONDITIONS = [
        'Good',
        'Damaged',
        'Incomplete',
        'For inspection',
        'Rejected',
    ];

    private const DISPOSITIONS = [
        'Return to stock',
        'For repair',
        'For disposal',
        'Quarantine',
        'Return to branch',
    ];

    public function mount(): void
    {
        $this->receivedBy = Auth::user()?->name ?? '';
        $this->receivedDate = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedWarehouseFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        if (!in_array($tab, ['awaiting', 'draft', 'completed'], true)) {
            return;
        }

        $this->tab = $tab;
        if ($tab === 'awaiting') {
            $this->warehouseFilter = '';
        }
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->warehouseFilter = '';
        $this->perPage = 10;
        $this->resetPage();
    }

    private function poaQueueQuery()
    {
        $itemTotals = DB::table('tbl_poa_items')
            ->selectRaw('poa_id, SUM(quantity) as expected_quantity, COUNT(*) as item_count')
            ->groupBy('poa_id');

        $receivedTotals = DB::table('tbl_goods_return_slip_items')
            ->selectRaw('goods_return_slip_id, SUM(received_quantity) as received_quantity')
            ->groupBy('goods_return_slip_id');

        return DB::table('tbl_poa as p')
            ->leftJoin('tbl_replacements as r', 'r.id', '=', 'p.replacement_id')
            ->leftJoin('tbl_zret_returns as zret', 'zret.id', '=', 'p.zret_return_id')
            ->leftJoin('tbl_bookings as replacement_booking', 'replacement_booking.so_number', '=', 'r.so_number')
            ->leftJoin('tbl_bookings as source_booking', function ($join) {
                $join->on('source_booking.id', '=', DB::raw('COALESCE(zret.booking_id, r.booking_id)'));
            })
            ->leftJoin('tbl_customers as customer', function ($join) {
                $join->on('customer.id', '=', DB::raw('COALESCE(replacement_booking.customer_id, source_booking.customer_id)'));
            })
            ->leftJoin('tbl_goods_return_slips as grs', 'grs.poa_id', '=', 'p.id')
            ->leftJoinSub($itemTotals, 'item_totals', 'item_totals.poa_id', '=', 'p.id')
            ->leftJoinSub($receivedTotals, 'received_totals', 'received_totals.goods_return_slip_id', '=', 'grs.id')
            ->where('p.is_active', true)
            ->where(function ($query) {
                $query->whereNull('p.zret_return_id')
                    ->orWhereNotNull('p.actual_pullout_at');
            })
            ->select([
                'p.id as poa_id',
                'p.poa_number',
                'p.status as poa_status',
                'p.scheduled_pullout_date',
                'p.actual_pullout_at',
                'p.created_at as poa_created_at',
                DB::raw('COALESCE(r.so_number, source_booking.so_number) as replacement_so_number'),
                DB::raw('COALESCE(r.do_number, source_booking.do_number) as replacement_do_number'),
                'zret.zret_number',
                'customer.name as customer_name',
                'customer.bp_code',
                'grs.id as grs_id',
                'grs.grs_number',
                'grs.status as grs_status',
                'grs.receipt_outcome',
                'grs.has_exceptions',
                'grs.warehouse',
                'grs.received_at',
                'item_totals.item_count',
                'item_totals.expected_quantity',
                'received_totals.received_quantity',
            ]);
    }

    private function applyTab($query, string $tab)
    {
        return match ($tab) {
            'draft' => $query->where('grs.status', GoodsReturnSlip::STATUS_DRAFT),
            'completed' => $query->where('grs.status', GoodsReturnSlip::STATUS_COMPLETED),
            default => $query->whereNull('grs.id'),
        };
    }

    private function applyFilters($query)
    {
        $search = trim($this->search);

        return $query
            ->when($search, function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('p.poa_number', 'like', "%{$search}%")
                        ->orWhere('r.so_number', 'like', "%{$search}%")
                        ->orWhere('r.do_number', 'like', "%{$search}%")
                        ->orWhere('zret.zret_number', 'like', "%{$search}%")
                        ->orWhere('source_booking.so_number', 'like', "%{$search}%")
                        ->orWhere('source_booking.do_number', 'like', "%{$search}%")
                        ->orWhere('customer.name', 'like', "%{$search}%")
                        ->orWhere('grs.grs_number', 'like', "%{$search}%");
                });
            })
            ->when($this->warehouseFilter, fn($q) => $q->where('grs.warehouse', $this->warehouseFilter));
    }

    public function openReceiving(int $poaId): void
    {
        $poa = $this->poaQueueQuery()
            ->where('p.id', $poaId)
            ->first();

        abort_if(!$poa, 404);

        if ($poa->grs_status === GoodsReturnSlip::STATUS_COMPLETED) {
            session()->flash('error', 'This GRS is already completed and can no longer be edited.');
            return;
        }

        $this->resetValidation();
        $this->selectedPoaId = (int) $poa->poa_id;
        $this->selectedGrsId = $poa->grs_id ? (int) $poa->grs_id : null;
        $this->selectedPoa = [
            'poa_number' => $poa->poa_number,
            'replacement_so_number' => $poa->replacement_so_number,
            'replacement_do_number' => $poa->replacement_do_number,
            'customer_name' => $poa->customer_name ?: 'N/A',
            'bp_code' => $poa->bp_code,
        ];

        $grs = $this->selectedGrsId
            ? DB::table('tbl_goods_return_slips')->where('id', $this->selectedGrsId)->first()
            : null;

        $savedItems = $this->selectedGrsId
            ? DB::table('tbl_goods_return_slip_items')
                ->where('goods_return_slip_id', $this->selectedGrsId)
                ->get()
                ->keyBy('poa_item_id')
            : collect();

        $this->items = DB::table('tbl_poa_items as poa_item')
            ->join('tbl_products as product', 'product.id', '=', 'poa_item.product_id')
            ->where('poa_item.poa_id', $poaId)
            ->orderBy('poa_item.id')
            ->select([
                'poa_item.id as poa_item_id',
                'poa_item.product_id',
                'poa_item.quantity as expected_quantity',
                'poa_item.remarks as poa_item_remarks',
                'product.material_code',
                'product.material_description',
                'product.unit_of_measure',
            ])
            ->get()
            ->map(function ($item) use ($savedItems) {
                $saved = $savedItems->get($item->poa_item_id);

                return [
                    'poa_item_id' => (int) $item->poa_item_id,
                    'product_id' => (int) $item->product_id,
                    'material_code' => $item->material_code,
                    'material_description' => $item->material_description,
                    'unit_of_measure' => $item->unit_of_measure,
                    'expected_quantity' => (float) $item->expected_quantity,
                    'received_quantity' => (float) ($saved->received_quantity ?? $item->expected_quantity),
                    'item_condition' => $saved->item_condition ?? 'Good',
                    'disposition' => $saved->disposition ?? 'Return to stock',
                    'remarks' => $saved->remarks ?? $item->poa_item_remarks ?? '',
                ];
            })
            ->values()
            ->all();

        $this->warehouse = $grs->warehouse ?? 'Tambo Warehouse';
        $this->warehouseReference = $grs->warehouse_reference ?? '';
        $this->receivedBy = $grs->received_by ?? (Auth::user()?->name ?? '');
        $this->receivedDate = $grs?->received_at
            ? Carbon::parse($grs->received_at)->toDateString()
            : now()->toDateString();
        $this->remarks = $grs->remarks ?? '';
        $this->showReceivingModal = true;
    }

    public function closeReceiving(): void
    {
        $this->showReceivingModal = false;
        $this->selectedPoaId = null;
        $this->selectedGrsId = null;
        $this->selectedPoa = [];
        $this->items = [];
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return [
            'selectedPoaId' => 'required|integer|exists:tbl_poa,id',
            'warehouse' => 'required|string|max:100',
            'warehouseReference' => 'nullable|string|max:100',
            'receivedBy' => 'required|string|max:150',
            'receivedDate' => 'required|date|before_or_equal:today',
            'remarks' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.poa_item_id' => 'required|integer|exists:tbl_poa_items,id',
            'items.*.received_quantity' => 'required|numeric|min:0',
            'items.*.item_condition' => 'required|in:' . implode(',', self::CONDITIONS),
            'items.*.disposition' => 'required|in:' . implode(',', self::DISPOSITIONS),
            'items.*.remarks' => 'nullable|string|max:500',
        ];
    }

    public function saveDraft(): void
    {
        [$grsId, $grsNumber] = $this->persist(GoodsReturnSlip::STATUS_DRAFT);

        AuditLog::write(
            module: 'grs',
            bookingId: null,
            picklistId: null,
            action: 'save_grs_draft',
            description: "GRS draft saved for POA {$this->selectedPoa['poa_number']}.",
            loggableType: GoodsReturnSlip::class,
            loggableId: $grsId,
        );

        $this->closeReceiving();
        $this->tab = 'draft';
        $this->resetPage();
        session()->flash('success', 'The warehouse receipt was saved as a GRS draft.');
    }

    public function completeGrs(): void
    {
        if (collect($this->items)->sum(fn($item) => (float) ($item['received_quantity'] ?? 0)) <= 0) {
            throw ValidationException::withMessages([
                'items' => 'Enter at least one received quantity before creating the GRS.',
            ]);
        }

        [$grsId, $grsNumber] = $this->persist(GoodsReturnSlip::STATUS_COMPLETED);

        AuditLog::write(
            module: 'grs',
            bookingId: null,
            picklistId: null,
            action: 'create_grs',
            description: "GRS {$grsNumber} created for POA {$this->selectedPoa['poa_number']}.",
            newValues: ['grs_number' => $grsNumber, 'status' => GoodsReturnSlip::STATUS_COMPLETED],
            loggableType: GoodsReturnSlip::class,
            loggableId: $grsId,
        );

        $this->closeReceiving();
        $this->tab = 'completed';
        $this->resetPage();
        session()->flash('success', "GRS {$grsNumber} was created successfully.");
    }

    private function persist(string $status): array
    {
        $this->validate();

        return DB::transaction(function () use ($status) {
            $poaItems = DB::table('tbl_poa_items')
                ->where('poa_id', $this->selectedPoaId)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $submitted = collect($this->items)->keyBy('poa_item_id');

            if ($poaItems->isEmpty() || $poaItems->keys()->diff($submitted->keys())->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'The POA items changed. Close this form and open it again.',
                ]);
            }

            $validationErrors = [];
            $exceptionLines = [];
            $expectedTotal = 0.0;
            $receivedTotal = 0.0;
            $allReceivedItemsRejected = true;

            foreach ($poaItems->values() as $index => $poaItem) {
                $item = $submitted->get($poaItem->id);
                $received = (float) ($item['received_quantity'] ?? 0);
                $expected = (float) $poaItem->quantity;
                $condition = $item['item_condition'] ?? 'Good';
                $disposition = $item['disposition'] ?? 'Return to stock';
                $hasException = abs($received - $expected) > 0.0005
                    || $condition !== 'Good'
                    || $disposition !== 'Return to stock';

                $expectedTotal += $expected;
                $receivedTotal += $received;
                if ($received > 0 && $condition !== 'Rejected') {
                    $allReceivedItemsRejected = false;
                }

                if ($received > $expected) {
                    $validationErrors["items.{$index}.received_quantity"] = "Received quantity cannot exceed {$expected}.";
                }

                if ($status === GoodsReturnSlip::STATUS_COMPLETED && $hasException && blank($item['remarks'] ?? null)) {
                    $validationErrors["items.{$index}.remarks"] = 'Explain the shortage, condition, or non-standard disposition.';
                }

                if ($hasException) {
                    $exceptionLines[] = "Item {$poaItem->id}: expected {$expected}, received {$received}, {$condition}, {$disposition}";
                }
            }

            if ($validationErrors) {
                throw ValidationException::withMessages($validationErrors);
            }

            $hasExceptions = !empty($exceptionLines);
            $receiptOutcome = $status === GoodsReturnSlip::STATUS_DRAFT
                ? 'pending'
                : ($allReceivedItemsRejected && $receivedTotal > 0
                    ? 'rejected'
                    : ($receivedTotal + 0.0005 < $expectedTotal
                        ? 'partial'
                        : ($hasExceptions ? 'exception' : 'complete')));

            $existing = DB::table('tbl_goods_return_slips')
                ->where('poa_id', $this->selectedPoaId)
                ->lockForUpdate()
                ->first();

            if ($existing?->status === GoodsReturnSlip::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'items' => 'This GRS was already completed by another user.',
                ]);
            }

            $receivedAt = Carbon::parse($this->receivedDate)
                ->setTimeFromTimeString(now()->format('H:i:s'));
            $grsNumber = $existing->grs_number ?? null;

            if ($status === GoodsReturnSlip::STATUS_COMPLETED && !$grsNumber) {
                $grsNumber = $this->nextGrsNumber();
            }

            $values = [
                'grs_number' => $grsNumber,
                'status' => $status,
                'receipt_outcome' => $receiptOutcome,
                'has_exceptions' => $hasExceptions,
                'exception_summary' => $hasExceptions ? implode('; ', $exceptionLines) : null,
                'warehouse' => trim($this->warehouse),
                'warehouse_reference' => trim($this->warehouseReference) ?: null,
                'received_by' => trim($this->receivedBy),
                'received_at' => $receivedAt,
                'remarks' => trim($this->remarks) ?: null,
                'completed_at' => $status === GoodsReturnSlip::STATUS_COMPLETED ? now() : null,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('tbl_goods_return_slips')->where('id', $existing->id)->update($values);
                $grsId = (int) $existing->id;
            } else {
                $grsId = (int) DB::table('tbl_goods_return_slips')->insertGetId($values + [
                    'poa_id' => $this->selectedPoaId,
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                ]);
            }

            $itemRows = [];

            foreach ($poaItems as $poaItem) {
                $item = $submitted->get($poaItem->id);

                $itemRows[] = [
                    'goods_return_slip_id' => $grsId,
                    'poa_item_id' => $poaItem->id,
                    'product_id' => $poaItem->product_id,
                    'expected_quantity' => $poaItem->quantity,
                    'received_quantity' => (float) $item['received_quantity'],
                    'item_condition' => $item['item_condition'],
                    'disposition' => $item['disposition'],
                    'remarks' => trim($item['remarks'] ?? '') ?: null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('tbl_goods_return_slip_items')->upsert(
                $itemRows,
                ['goods_return_slip_id', 'poa_item_id'],
                [
                    'product_id',
                    'expected_quantity',
                    'received_quantity',
                    'item_condition',
                    'disposition',
                    'remarks',
                    'updated_at',
                ]
            );

            if ($status === GoodsReturnSlip::STATUS_COMPLETED) {
                $poa = DB::table('tbl_poa')
                    ->where('id', $this->selectedPoaId)
                    ->lockForUpdate()
                    ->first();

                if ($poa->zret_return_id && !$poa->actual_pullout_at) {
                    throw ValidationException::withMessages([
                        'items' => 'DPC must confirm the customer pullout before the warehouse can complete this GRS.',
                    ]);
                }

                DB::table('tbl_poa')->where('id', $this->selectedPoaId)->update([
                    'status' => 'completed',
                    'actual_pullout_at' => $poa->actual_pullout_at ?: now(),
                    'updated_at' => now(),
                ]);

                if ($poa->zret_return_id) {
                    DB::table('tbl_zret_returns')->where('id', $poa->zret_return_id)->update([
                        'status' => \App\Models\ZretReturn::STATUS_RECEIVED,
                        'updated_at' => now(),
                    ]);
                }
            }

            return [$grsId, $grsNumber];
        });
    }

    private function nextGrsNumber(): string
    {
        $last = DB::table('tbl_goods_return_slips')
            ->whereNotNull('grs_number')
            ->orderByDesc('grs_number')
            ->lockForUpdate()
            ->value('grs_number');

        $sequence = $last && str_starts_with($last, '562')
            ? ((int) substr($last, 3)) + 1
            : 1;

        return '562' . str_pad((string) $sequence, 7, '0', STR_PAD_LEFT);
    }

    public function render()
    {
        $records = $this->applyFilters(
            $this->applyTab($this->poaQueueQuery(), $this->tab)
        )
            ->orderByDesc($this->tab === 'completed' ? 'grs.completed_at' : 'p.updated_at')
            ->paginate($this->perPage);

        $countRow = DB::table('tbl_poa as p')
            ->leftJoin('tbl_goods_return_slips as grs', 'grs.poa_id', '=', 'p.id')
            ->where('p.is_active', true)
            ->where(function ($query) {
                $query->whereNull('p.zret_return_id')
                    ->orWhereNotNull('p.actual_pullout_at');
            })
            ->selectRaw(
                'SUM(CASE WHEN grs.id IS NULL THEN 1 ELSE 0 END) as awaiting_count,
                 SUM(CASE WHEN grs.status = ? THEN 1 ELSE 0 END) as draft_count,
                 SUM(CASE WHEN grs.status = ? THEN 1 ELSE 0 END) as completed_count',
                [GoodsReturnSlip::STATUS_DRAFT, GoodsReturnSlip::STATUS_COMPLETED]
            )
            ->first();

        $counts = [
            'awaiting' => (int) ($countRow->awaiting_count ?? 0),
            'draft' => (int) ($countRow->draft_count ?? 0),
            'completed' => (int) ($countRow->completed_count ?? 0),
        ];

        $warehouses = DB::table('tbl_goods_return_slips')
            ->whereNotNull('warehouse')
            ->distinct()
            ->orderBy('warehouse')
            ->pluck('warehouse');

        return view('livewire.document.goods-return-slip-list', [
            'records' => $records,
            'counts' => $counts,
            'warehouses' => $warehouses,
            'conditionOptions' => self::CONDITIONS,
            'dispositionOptions' => self::DISPOSITIONS,
        ])->layout('layouts.app', ['title' => 'Goods Return Slips']);
    }
}
