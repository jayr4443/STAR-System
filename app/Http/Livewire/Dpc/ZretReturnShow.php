<?php

namespace App\Http\Livewire\Dpc;

use App\Models\ZretReturn;
use App\Services\AuditLog;
use App\Services\ZretReturnLifecycle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ZretReturnShow extends Component
{
    public int $zretReturnId;
    public array $return = [];
    public array $items = [];
    public array $activity = [];
    public int $currentStage = 1;
    public string $displayStatus = 'Return Filed';
    public string $lifecycleKey = 'return_filed';
    public array $assignees = [];
    public string $assignedTo = '';
    public bool $showPulloutModal = false;
    public string $actualPulloutAt = '';

    public function mount(ZretReturn $zretReturn): void
    {
        $this->zretReturnId = $zretReturn->id;
        $this->loadReturn();
    }

    private function loadReturn(): void
    {
        $record = DB::table('tbl_zret_returns as zret')
            ->join('tbl_bookings as booking', 'booking.id', '=', 'zret.booking_id')
            ->leftJoin('tbl_customers as customer', 'customer.id', '=', 'booking.customer_id')
            ->leftJoin('tbl_customers as ship_to', 'ship_to.id', '=', 'booking.ship_to_customer_id')
            ->leftJoin('tbl_pull_out_reasons as reason', 'reason.id', '=', 'zret.pull_out_reason_id')
            ->leftJoin('tbl_users as filer', 'filer.id', '=', 'zret.created_by')
            ->leftJoin('tbl_users as assignee', 'assignee.id', '=', 'zret.assigned_to')
            ->leftJoin('tbl_users as assigner', 'assigner.id', '=', 'zret.assigned_by')
            ->leftJoin('tbl_poa as poa', 'poa.zret_return_id', '=', 'zret.id')
            ->leftJoin('tbl_users as poa_creator', 'poa_creator.id', '=', 'poa.created_by')
            ->leftJoin('tbl_goods_return_slips as grs', 'grs.poa_id', '=', 'poa.id')
            ->leftJoin('tbl_users as grs_creator', 'grs_creator.id', '=', 'grs.created_by')
            ->leftJoin('tbl_credit_memos as credit_memo', 'credit_memo.zret_return_id', '=', 'zret.id')
            ->where('zret.id', $this->zretReturnId)
            ->select([
                'zret.*',
                'booking.so_number',
                'booking.do_number',
                'customer.name as customer_name',
                'customer.bp_code',
                'customer.address as customer_address',
                'ship_to.name as ship_to_name',
                'reason.pull_out_reason_code',
                'reason.description as reason_description',
                'filer.name as filed_by_name',
                'assignee.name as assigned_to_name',
                'assigner.name as assigned_by_name',
                'poa.id as poa_id',
                'poa.poa_number',
                'poa.status as poa_status',
                'poa.scheduled_pullout_date',
                'poa.actual_pullout_at',
                'poa.created_at as poa_created_at',
                'poa_creator.name as poa_created_by_name',
                'grs.id as grs_id',
                'grs.grs_number',
                'grs.status as grs_status',
                'grs.warehouse',
                'grs.warehouse_reference',
                'grs.received_by',
                'grs.received_at',
                'grs.created_at as grs_created_at',
                'grs.completed_at as grs_completed_at',
                'grs_creator.name as grs_created_by_name',
                'grs.receipt_outcome',
                'grs.has_exceptions',
                'grs.exception_summary',
                'credit_memo.id as credit_memo_id',
                'credit_memo.credit_memo_number',
                'credit_memo.status as credit_memo_status',
                'credit_memo.sap_reference_number',
                'credit_memo.created_at as credit_memo_created_at',
                'credit_memo.completed_at as credit_memo_completed_at',
            ])
            ->first();

        abort_if(!$record, 404);
        $this->return = (array) $record;
        $this->assignedTo = $record->assigned_to ? (string) $record->assigned_to : '';
        $this->assignees = DB::table('tbl_users')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'department'])
            ->map(fn($user) => (array) $user)
            ->all();

        $receivedByProduct = collect();
        if ($record->grs_id) {
            $receivedByProduct = DB::table('tbl_goods_return_slip_items')
                ->where('goods_return_slip_id', $record->grs_id)
                ->orderBy('poa_item_id')
                ->get()
                ->groupBy('product_id');
        }

        $this->items = DB::table('tbl_zret_return_items as item')
            ->join('tbl_products as product', 'product.id', '=', 'item.product_id')
            ->where('item.zret_return_id', $this->zretReturnId)
            ->orderBy('item.id')
            ->select([
                'item.id',
                'item.product_id',
                'item.original_quantity',
                'item.return_quantity',
                'item.unit_price',
                'item.total_amount',
                'item.remarks',
                'product.material_code',
                'product.material_description',
                'product.unit_of_measure',
            ])
            ->get()
            ->map(function ($item) use ($receivedByProduct) {
                $receipts = $receivedByProduct->get($item->product_id, collect());
                $receipt = $receipts->shift();

                return [
                    ...((array) $item),
                    'received_quantity' => (float) ($receipt->received_quantity ?? 0),
                    'condition' => $receipt->item_condition ?? '',
                    'disposition' => $receipt->disposition ?? '',
                ];
            })
            ->all();

        $this->resolveLifecycle($record);
        $this->buildActivity($record);
    }

    private function resolveLifecycle(object $record): void
    {
        $lifecycle = ZretReturnLifecycle::resolve($record);
        $this->currentStage = $lifecycle['step'];
        $this->displayStatus = $lifecycle['label'];
        $this->lifecycleKey = $lifecycle['key'];
    }

    private function buildActivity(object $record): void
    {
        $events = [[
            'title' => 'Return filed',
            'description' => "Filed by " . ($record->filed_by_name ?: 'Unknown user'),
            'timestamp' => $record->filed_at ?: $record->created_at,
        ]];

        if ($record->poa_id) {
            $events[] = [
                'title' => 'POA created',
                'description' => $record->poa_number . ' · ' . ($record->poa_created_by_name ?: 'Unknown user'),
                'timestamp' => $record->poa_created_at,
            ];
        }
        if ($record->actual_pullout_at) {
            $events[] = [
                'title' => 'Pullout confirmed',
                'description' => 'Items released for transport to the warehouse',
                'timestamp' => $record->actual_pullout_at,
            ];
        }
        if ($record->grs_id) {
            $events[] = [
                'title' => 'Warehouse receiving started',
                'description' => ($record->warehouse ?: 'Warehouse') . ' · ' . ($record->grs_created_by_name ?: $record->received_by ?: 'Unknown user'),
                'timestamp' => $record->grs_created_at,
            ];
        }
        if ($record->grs_completed_at) {
            $events[] = [
                'title' => 'GRS completed',
                'description' => ($record->grs_number ?: 'GRS') . ' · Ready for Credit Memo',
                'timestamp' => $record->grs_completed_at,
            ];
        }
        if ($record->credit_memo_id) {
            $events[] = [
                'title' => $record->credit_memo_status === 'completed' ? 'Credit Memo completed' : 'Credit Memo draft created',
                'description' => $record->credit_memo_number . ($record->sap_reference_number ? ' · SAP ' . $record->sap_reference_number : ''),
                'timestamp' => $record->credit_memo_completed_at ?: $record->credit_memo_created_at,
            ];
        }

        $this->activity = collect($events)
            ->filter(fn($event) => !empty($event['timestamp']))
            ->sortByDesc('timestamp')
            ->values()
            ->all();
    }

    public function openPulloutConfirmation(): void
    {
        if (empty($this->return['poa_id']) || !empty($this->return['actual_pullout_at'])) {
            return;
        }

        $this->actualPulloutAt = now()->format('Y-m-d\TH:i');
        $this->showPulloutModal = true;
        $this->resetValidation('actualPulloutAt');
    }

    public function closePulloutConfirmation(): void
    {
        $this->showPulloutModal = false;
        $this->actualPulloutAt = '';
        $this->resetValidation('actualPulloutAt');
    }

    public function confirmPullout(): void
    {
        $this->validate([
            'actualPulloutAt' => 'required|date|before_or_equal:now',
        ]);

        $pulloutAt = Carbon::parse($this->actualPulloutAt);

        DB::transaction(function () use ($pulloutAt) {
            $poa = DB::table('tbl_poa')
                ->where('id', $this->return['poa_id'])
                ->where('zret_return_id', $this->zretReturnId)
                ->lockForUpdate()
                ->first();

            if (!$poa || $poa->actual_pullout_at) {
                throw ValidationException::withMessages([
                    'actualPulloutAt' => 'This POA was already confirmed or is no longer available.',
                ]);
            }

            DB::table('tbl_poa')->where('id', $poa->id)->update([
                'status' => 'pulled_out',
                'actual_pullout_at' => $pulloutAt,
                'updated_at' => now(),
            ]);
        });

        AuditLog::write(
            module: 'poa',
            bookingId: $this->return['booking_id'],
            picklistId: null,
            action: 'confirm_pullout',
            description: "Pullout confirmed for POA {$this->return['poa_number']}.",
            newValues: ['actual_pullout_at' => $pulloutAt->toDateTimeString()],
            loggableType: ZretReturn::class,
            loggableId: $this->zretReturnId,
        );

        $this->closePulloutConfirmation();
        $this->loadReturn();
        session()->flash('success', 'Pullout was confirmed. The return is now in transit to the warehouse.');
    }

    public function updateAssignment(): void
    {
        if (($this->return['status'] ?? null) === ZretReturn::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['assignedTo' => 'A cancelled return cannot be reassigned.']);
        }

        $this->validate([
            'assignedTo' => 'nullable|integer|exists:tbl_users,id',
        ]);

        $assigneeId = $this->assignedTo !== '' ? (int) $this->assignedTo : null;
        if ($assigneeId && !DB::table('tbl_users')->where('id', $assigneeId)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['assignedTo' => 'Select an active user.']);
        }

        $oldAssignee = $this->return['assigned_to'] ?? null;
        DB::table('tbl_zret_returns')->where('id', $this->zretReturnId)->update([
            'assigned_to' => $assigneeId,
            'assigned_by' => Auth::id(),
            'assigned_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLog::write(
            module: 'zret',
            bookingId: $this->return['booking_id'],
            picklistId: null,
            action: 'assign_zret_owner',
            description: $assigneeId ? 'Return owner updated.' : 'Return owner cleared.',
            oldValues: ['assigned_to' => $oldAssignee],
            newValues: ['assigned_to' => $assigneeId],
            loggableType: ZretReturn::class,
            loggableId: $this->zretReturnId,
        );

        $this->loadReturn();
        session()->flash('success', $assigneeId ? 'Return owner was updated.' : 'Return owner was cleared.');
    }

    public function render()
    {
        return view('livewire.dpc.zret-return-show')
            ->layout('layouts.app', ['title' => $this->return['zret_number'] ?? 'Customer Return']);
    }
}
