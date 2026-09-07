<?php

namespace App\Http\Livewire\Replacement;

use App\Models\GoodsReturnSlip;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ReplacementList extends Component
{
    use WithPagination;

    public string $tab = 'awaiting';
    public string $search = '';
    public int $perPage = 10;

    protected $queryString = [
        'tab' => ['except' => 'awaiting'],
        'search' => ['except' => ''],
        'perPage' => ['except' => 10],
    ];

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
        if (!in_array($tab, ['awaiting', 'receiving', 'completed'], true)) {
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
        $totals = DB::table('tbl_replacement_items')
            ->selectRaw('replacement_id, COUNT(*) as item_count, SUM(quantity) as replacement_quantity')
            ->groupBy('replacement_id');

        return DB::table('tbl_replacements as replacement')
            ->join('tbl_bookings as original', 'original.id', '=', 'replacement.booking_id')
            ->leftJoin('tbl_bookings as replacement_booking', 'replacement_booking.so_number', '=', 'replacement.so_number')
            ->leftJoin('tbl_customers as customer', function ($join) {
                $join->on('customer.id', '=', DB::raw('COALESCE(replacement_booking.customer_id, original.customer_id)'));
            })
            ->leftJoin('tbl_charging_department as department', 'department.id', '=', 'replacement.charging_department_id')
            ->leftJoin('tbl_pull_out_reasons as reason', 'reason.id', '=', 'replacement.pull_out_reason_id')
            ->leftJoin('tbl_poa as poa', 'poa.replacement_id', '=', 'replacement.id')
            ->leftJoin('tbl_goods_return_slips as grs', 'grs.poa_id', '=', 'poa.id')
            ->leftJoinSub($totals, 'totals', 'totals.replacement_id', '=', 'replacement.id')
            ->where('replacement.is_active', true)
            ->select([
                'replacement.*',
                'original.so_number as original_so_number',
                'original.do_number as original_do_number',
                'replacement_booking.id as replacement_booking_id',
                'customer.name as customer_name',
                'customer.bp_code',
                'department.charging_department',
                'reason.pull_out_reason_code',
                'reason.description as reason_description',
                'poa.id as poa_id',
                'poa.poa_number',
                'grs.id as grs_id',
                'grs.grs_number',
                'grs.status as grs_status',
                'totals.item_count',
                'totals.replacement_quantity',
            ]);
    }

    private function applyTab($query, string $tab)
    {
        return match ($tab) {
            'receiving' => $query->where('grs.status', GoodsReturnSlip::STATUS_DRAFT),
            'completed' => $query->where('grs.status', GoodsReturnSlip::STATUS_COMPLETED),
            default => $query->whereNull('grs.id'),
        };
    }

    private function applySearch($query)
    {
        $search = trim($this->search);

        return $query->when($search, function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner->where('replacement.replacement_number', 'like', "%{$search}%")
                    ->orWhere('replacement.so_number', 'like', "%{$search}%")
                    ->orWhere('replacement.do_number', 'like', "%{$search}%")
                    ->orWhere('original.so_number', 'like', "%{$search}%")
                    ->orWhere('original.do_number', 'like', "%{$search}%")
                    ->orWhere('customer.name', 'like', "%{$search}%")
                    ->orWhere('poa.poa_number', 'like', "%{$search}%")
                    ->orWhere('grs.grs_number', 'like', "%{$search}%");
            });
        });
    }

    public function render()
    {
        $records = $this->applySearch($this->applyTab($this->baseQuery(), $this->tab))
            ->orderByDesc('replacement.updated_at')
            ->paginate($this->perPage);

        $counts = [
            'awaiting' => $this->applyTab($this->baseQuery(), 'awaiting')->count(),
            'receiving' => $this->applyTab($this->baseQuery(), 'receiving')->count(),
            'completed' => $this->applyTab($this->baseQuery(), 'completed')->count(),
        ];

        return view('livewire.replacement.replacement-list', compact('records', 'counts'))
            ->layout('layouts.app', ['title' => 'Replacements']);
    }
}
