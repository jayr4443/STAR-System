<?php

namespace App\Http\Livewire\Dpc;

use App\Models\CreditMemo;
use App\Models\GoodsReturnSlip;
use App\Models\ZretReturn;
use App\Services\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class CreditMemoList extends Component
{
    use WithPagination;

    public string $tab = 'ready';
    public string $search = '';
    public int $perPage = 10;
    public bool $showMemoModal = false;
    public ?int $selectedZretId = null;
    public ?int $selectedCreditMemoId = null;
    public array $selectedReturn = [];
    public array $items = [];
    public string $memoDate = '';
    public string $sapReferenceNumber = '';
    public string $notes = '';

    protected $queryString = [
        'tab' => ['except' => 'ready'],
        'search' => ['except' => ''],
        'perPage' => ['except' => 10],
    ];

    public function mount(): void
    {
        $this->memoDate = now()->toDateString();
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
        if (!in_array($tab, ['ready', 'draft', 'completed'], true)) {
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

    private function baseQuery()
    {
        $returnTotals = DB::table('tbl_zret_return_items')
            ->selectRaw('zret_return_id, COUNT(*) as item_count, SUM(return_quantity) as return_quantity, SUM(total_amount) as return_value')
            ->groupBy('zret_return_id');

        $receivedTotals = DB::table('tbl_goods_return_slip_items')
            ->selectRaw('goods_return_slip_id, SUM(received_quantity) as received_quantity')
            ->groupBy('goods_return_slip_id');

        return DB::table('tbl_zret_returns as zret')
            ->join('tbl_bookings as booking', 'booking.id', '=', 'zret.booking_id')
            ->leftJoin('tbl_customers as customer', 'customer.id', '=', 'booking.customer_id')
            ->join('tbl_poa as poa', 'poa.zret_return_id', '=', 'zret.id')
            ->join('tbl_goods_return_slips as grs', 'grs.poa_id', '=', 'poa.id')
            ->leftJoin('tbl_credit_memos as memo', 'memo.zret_return_id', '=', 'zret.id')
            ->leftJoin('tbl_users as owner', 'owner.id', '=', 'zret.assigned_to')
            ->leftJoinSub($returnTotals, 'return_totals', 'return_totals.zret_return_id', '=', 'zret.id')
            ->leftJoinSub($receivedTotals, 'received_totals', 'received_totals.goods_return_slip_id', '=', 'grs.id')
            ->where('grs.status', GoodsReturnSlip::STATUS_COMPLETED)
            ->where('zret.status', '!=', ZretReturn::STATUS_CANCELLED)
            ->select([
                'zret.id as zret_id', 'zret.zret_number', 'zret.reference_type', 'zret.reference_number',
                'booking.id as booking_id', 'booking.so_number', 'booking.do_number',
                'customer.name as customer_name', 'customer.bp_code', 'owner.name as owner_name',
                'poa.id as poa_id', 'poa.poa_number',
                'grs.id as grs_id', 'grs.grs_number', 'grs.completed_at as grs_completed_at',
                'grs.receipt_outcome', 'grs.has_exceptions', 'grs.exception_summary',
                'memo.id as credit_memo_id', 'memo.credit_memo_number', 'memo.status as credit_memo_status',
                'memo.memo_date', 'memo.sap_reference_number', 'memo.total_amount as credit_memo_amount',
                'return_totals.item_count', 'return_totals.return_quantity', 'return_totals.return_value',
                'received_totals.received_quantity',
            ]);
    }

    private function applyTab($query, string $tab)
    {
        return match ($tab) {
            'draft' => $query->where('memo.status', CreditMemo::STATUS_DRAFT),
            'completed' => $query->where('memo.status', CreditMemo::STATUS_COMPLETED),
            default => $query->whereNull('memo.id'),
        };
    }

    private function applySearch($query)
    {
        $search = trim($this->search);
        return $query->when($search, function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner->where('zret.zret_number', 'like', "%{$search}%")
                    ->orWhere('zret.reference_number', 'like', "%{$search}%")
                    ->orWhere('customer.name', 'like', "%{$search}%")
                    ->orWhere('poa.poa_number', 'like', "%{$search}%")
                    ->orWhere('grs.grs_number', 'like', "%{$search}%")
                    ->orWhere('memo.credit_memo_number', 'like', "%{$search}%")
                    ->orWhere('memo.sap_reference_number', 'like', "%{$search}%");
            });
        });
    }

    public function openMemo(int $zretId): void
    {
        $record = $this->baseQuery()->where('zret.id', $zretId)->first();
        abort_if(!$record, 404);

        if ($record->credit_memo_status === CreditMemo::STATUS_COMPLETED) {
            session()->flash('error', 'This Credit Memo is already completed and cannot be edited.');
            return;
        }

        $this->selectedZretId = $zretId;
        $this->selectedCreditMemoId = $record->credit_memo_id ? (int) $record->credit_memo_id : null;
        $this->selectedReturn = (array) $record;
        $this->memoDate = $record->memo_date ?: now()->toDateString();
        $this->sapReferenceNumber = $record->sap_reference_number ?: '';
        $this->notes = $this->selectedCreditMemoId
            ? (string) DB::table('tbl_credit_memos')->where('id', $this->selectedCreditMemoId)->value('notes')
            : '';

        $savedItems = $this->selectedCreditMemoId
            ? DB::table('tbl_credit_memo_items')->where('credit_memo_id', $this->selectedCreditMemoId)->get()->keyBy('zret_return_item_id')
            : collect();

        $receiptQueues = DB::table('tbl_goods_return_slip_items')
            ->where('goods_return_slip_id', $record->grs_id)
            ->orderBy('poa_item_id')
            ->get()
            ->groupBy('product_id');

        $this->items = DB::table('tbl_zret_return_items as item')
            ->join('tbl_products as product', 'product.id', '=', 'item.product_id')
            ->where('item.zret_return_id', $zretId)
            ->orderBy('item.id')
            ->select(['item.*', 'product.material_code', 'product.material_description', 'product.unit_of_measure'])
            ->get()
            ->map(function ($item) use ($savedItems, $receiptQueues) {
                $saved = $savedItems->get($item->id);
                $receipt = $receiptQueues->get($item->product_id, collect())->shift();
                $received = (float) ($receipt->received_quantity ?? 0);
                $unitValue = (float) $item->return_quantity > 0
                    ? (float) $item->total_amount / (float) $item->return_quantity
                    : 0;
                $defaultCredit = ($receipt->item_condition ?? '') === 'Rejected' ? 0 : $received;

                return [
                    'zret_return_item_id' => (int) $item->id,
                    'product_id' => (int) $item->product_id,
                    'material_code' => $item->material_code,
                    'material_description' => $item->material_description,
                    'unit_of_measure' => $item->unit_of_measure,
                    'received_quantity' => $received,
                    'item_condition' => $receipt->item_condition ?? 'Pending',
                    'disposition' => $receipt->disposition ?? 'Pending',
                    'credit_quantity' => (float) ($saved->credit_quantity ?? $defaultCredit),
                    'unit_value' => (float) ($saved->unit_value ?? $unitValue),
                    'remarks' => $saved->remarks ?? '',
                ];
            })
            ->all();

        $this->showMemoModal = true;
        $this->resetValidation();
    }

    public function closeMemo(): void
    {
        $this->showMemoModal = false;
        $this->selectedZretId = null;
        $this->selectedCreditMemoId = null;
        $this->selectedReturn = [];
        $this->items = [];
        $this->memoDate = now()->toDateString();
        $this->sapReferenceNumber = '';
        $this->notes = '';
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return [
            'selectedZretId' => 'required|integer|exists:tbl_zret_returns,id',
            'memoDate' => 'required|date|before_or_equal:today',
            'sapReferenceNumber' => ['nullable', 'string', 'max:100', Rule::unique('tbl_credit_memos', 'sap_reference_number')->ignore($this->selectedCreditMemoId)],
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.zret_return_item_id' => 'required|integer|exists:tbl_zret_return_items,id',
            'items.*.credit_quantity' => 'required|numeric|min:0',
            'items.*.remarks' => 'nullable|string|max:500',
        ];
    }

    public function saveDraft(): void
    {
        [$memoId, $memoNumber] = $this->persist(CreditMemo::STATUS_DRAFT);
        $this->afterPersist($memoId, $memoNumber, CreditMemo::STATUS_DRAFT);
    }

    public function completeMemo(): void
    {
        if (blank($this->sapReferenceNumber)) {
            throw ValidationException::withMessages([
                'sapReferenceNumber' => 'Enter the SAP Credit Memo number before completing this record.',
            ]);
        }
        if (collect($this->items)->sum(fn($item) => (float) ($item['credit_quantity'] ?? 0)) <= 0) {
            throw ValidationException::withMessages(['items' => 'Enter a credit quantity for at least one item.']);
        }

        [$memoId, $memoNumber] = $this->persist(CreditMemo::STATUS_COMPLETED);
        $this->afterPersist($memoId, $memoNumber, CreditMemo::STATUS_COMPLETED);
    }

    private function persist(string $status): array
    {
        $this->validate();

        return DB::transaction(function () use ($status) {
            $zret = DB::table('tbl_zret_returns')->where('id', $this->selectedZretId)->lockForUpdate()->first();
            $grs = DB::table('tbl_goods_return_slips')->where('poa_id', function ($query) {
                $query->select('id')->from('tbl_poa')->where('zret_return_id', $this->selectedZretId)->limit(1);
            })->lockForUpdate()->first();

            if (!$zret || !$grs || $grs->status !== GoodsReturnSlip::STATUS_COMPLETED) {
                throw ValidationException::withMessages(['items' => 'The completed GRS is no longer available for Credit Memo processing.']);
            }

            $existing = DB::table('tbl_credit_memos')->where('zret_return_id', $zret->id)->lockForUpdate()->first();
            if ($existing?->status === CreditMemo::STATUS_COMPLETED) {
                throw ValidationException::withMessages(['items' => 'This Credit Memo was already completed by another user.']);
            }

            $sourceItems = DB::table('tbl_zret_return_items')->where('zret_return_id', $zret->id)->get()->keyBy('id');
            $submitted = collect($this->items)->keyBy('zret_return_item_id');
            $receiptQueues = DB::table('tbl_goods_return_slip_items')
                ->where('goods_return_slip_id', $grs->id)
                ->orderBy('poa_item_id')
                ->get()
                ->groupBy('product_id');
            $authoritativeItems = [];
            $errors = [];
            $totalAmount = 0.0;

            foreach ($sourceItems->values() as $index => $source) {
                $item = $submitted->get($source->id);
                $creditQuantity = (float) ($item['credit_quantity'] ?? 0);
                $receipt = $receiptQueues->get($source->product_id, collect())->shift();
                $receivedQuantity = (float) ($receipt->received_quantity ?? 0);
                $condition = $receipt->item_condition ?? 'Pending';
                $unitValue = (float) $source->return_quantity > 0
                    ? (float) $source->total_amount / (float) $source->return_quantity
                    : 0;
                if ($creditQuantity > $receivedQuantity + 0.0005) {
                    $errors["items.{$index}.credit_quantity"] = "Credit quantity cannot exceed the received quantity of {$receivedQuantity}.";
                }
                if ($status === CreditMemo::STATUS_COMPLETED
                    && abs($creditQuantity - $receivedQuantity) > 0.0005
                    && blank($item['remarks'] ?? null)) {
                    $errors["items.{$index}.remarks"] = 'Explain why the credit quantity differs from the received quantity.';
                }
                if ($status === CreditMemo::STATUS_COMPLETED
                    && $condition === 'Rejected'
                    && $creditQuantity > 0
                    && blank($item['remarks'] ?? null)) {
                    $errors["items.{$index}.remarks"] = 'Explain why a rejected item is being credited.';
                }
                $authoritativeItems[$source->id] = [
                    'received_quantity' => $receivedQuantity,
                    'unit_value' => $unitValue,
                    'condition' => $condition,
                ];
                $totalAmount += round($creditQuantity * $unitValue, 2);
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $memoNumber = $existing->credit_memo_number ?? $this->nextMemoNumber();
            $values = [
                'status' => $status,
                'memo_date' => $this->memoDate,
                'sap_reference_number' => trim($this->sapReferenceNumber) ?: null,
                'total_amount' => round($totalAmount, 2),
                'notes' => trim($this->notes) ?: null,
                'completed_by' => $status === CreditMemo::STATUS_COMPLETED ? Auth::id() : null,
                'completed_at' => $status === CreditMemo::STATUS_COMPLETED ? now() : null,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('tbl_credit_memos')->where('id', $existing->id)->update($values);
                $memoId = (int) $existing->id;
            } else {
                $memoId = (int) DB::table('tbl_credit_memos')->insertGetId($values + [
                    'credit_memo_number' => $memoNumber,
                    'zret_return_id' => $zret->id,
                    'grs_id' => $grs->id,
                    'booking_id' => $zret->booking_id,
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                ]);
            }

            $rows = [];
            foreach ($sourceItems as $source) {
                $item = $submitted->get($source->id);
                $creditQuantity = (float) ($item['credit_quantity'] ?? 0);
                $receivedQuantity = $authoritativeItems[$source->id]['received_quantity'];
                $unitValue = $authoritativeItems[$source->id]['unit_value'];
                $rows[] = [
                    'credit_memo_id' => $memoId,
                    'zret_return_item_id' => $source->id,
                    'product_id' => $source->product_id,
                    'received_quantity' => $receivedQuantity,
                    'credit_quantity' => $creditQuantity,
                    'unit_value' => $unitValue,
                    'amount' => round($creditQuantity * $unitValue, 2),
                    'remarks' => trim($item['remarks'] ?? '') ?: null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('tbl_credit_memo_items')->upsert(
                $rows,
                ['credit_memo_id', 'zret_return_item_id'],
                ['received_quantity', 'credit_quantity', 'unit_value', 'amount', 'remarks', 'updated_at']
            );

            return [$memoId, $memoNumber];
        });
    }

    private function nextMemoNumber(): string
    {
        $prefix = 'CM' . now()->format('Ymd');
        $last = DB::table('tbl_credit_memos')
            ->where('credit_memo_number', 'like', "{$prefix}%")
            ->orderByDesc('credit_memo_number')
            ->lockForUpdate()
            ->value('credit_memo_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function afterPersist(int $memoId, string $memoNumber, string $status): void
    {
        AuditLog::write(
            module: 'credit_memo',
            bookingId: $this->selectedReturn['booking_id'],
            picklistId: null,
            action: $status === CreditMemo::STATUS_COMPLETED ? 'complete_credit_memo' : 'save_credit_memo_draft',
            description: "Credit Memo {$memoNumber} " . ($status === CreditMemo::STATUS_COMPLETED ? 'completed.' : 'saved as draft.'),
            newValues: ['credit_memo_number' => $memoNumber, 'status' => $status],
            loggableType: CreditMemo::class,
            loggableId: $memoId,
        );

        $this->closeMemo();
        $this->tab = $status === CreditMemo::STATUS_COMPLETED ? 'completed' : 'draft';
        $this->resetPage();
        session()->flash('success', "Credit Memo {$memoNumber} was " . ($status === CreditMemo::STATUS_COMPLETED ? 'completed.' : 'saved as a draft.'));
    }

    public function render()
    {
        $records = $this->applySearch($this->applyTab($this->baseQuery(), $this->tab))
            ->orderByDesc('grs.completed_at')
            ->paginate($this->perPage);
        $countRow = DB::table('tbl_zret_returns as zret')
            ->join('tbl_poa as poa', 'poa.zret_return_id', '=', 'zret.id')
            ->join('tbl_goods_return_slips as grs', 'grs.poa_id', '=', 'poa.id')
            ->leftJoin('tbl_credit_memos as memo', 'memo.zret_return_id', '=', 'zret.id')
            ->where('grs.status', GoodsReturnSlip::STATUS_COMPLETED)
            ->where('zret.status', '!=', ZretReturn::STATUS_CANCELLED)
            ->selectRaw(
                'SUM(CASE WHEN memo.id IS NULL THEN 1 ELSE 0 END) as ready_count,
                 SUM(CASE WHEN memo.status = ? THEN 1 ELSE 0 END) as draft_count,
                 SUM(CASE WHEN memo.status = ? THEN 1 ELSE 0 END) as completed_count',
                [CreditMemo::STATUS_DRAFT, CreditMemo::STATUS_COMPLETED]
            )
            ->first();

        $counts = [
            'ready' => (int) ($countRow->ready_count ?? 0),
            'draft' => (int) ($countRow->draft_count ?? 0),
            'completed' => (int) ($countRow->completed_count ?? 0),
        ];

        return view('livewire.dpc.credit-memo-list', compact('records', 'counts'))
            ->layout('layouts.app', ['title' => 'Credit Memos']);
    }
}
