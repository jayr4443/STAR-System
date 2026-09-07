<?php

namespace App\Http\Livewire\History;

use App\Models\Booking;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Livewire\Component;
use Livewire\WithPagination;

class HistoryList extends Component
{
    use WithPagination;

    public string $tab = 'completed';
    public string $search = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 10;

    // View modal
    public ?int $viewBookingId = null;
    public ?Booking $viewBookingData = null;

    public string $sortField = 'transaction_date';
    public string $sortDirection = 'desc';

    protected $queryString = [
        'tab' => ['except' => 'completed'],
        'search' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'perPage' => ['except' => 10],
        'sortField' => ['except' => 'transaction_date'],
        'sortDirection' => ['except' => 'desc'],
    ];

    protected array $sortableFields = [
        'so_number',
        'do_number',
        'sold_to_name',
        'status',
        'items_count',
        'transaction_date',
        'module',
        'action',
        'user_name',
    ];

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

    public function updatedTab(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->clampDates(); $this->resetPage(); }
    public function updatedDateTo(): void { $this->clampDates(); $this->resetPage(); }
    public function updatedPerPage(): void { $this->resetPage(); }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['completed', 'deleted', 'audit'], true)) {
            $this->tab = $tab;
            $this->sortField = 'transaction_date';
            $this->sortDirection = 'desc';
            $this->resetPage();
        }
    }

    public function sortBy(string $field): void
    {
        if (!in_array($field, $this->sortableFields, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->perPage = 10;
        $this->sortField = 'transaction_date';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    private function clampDates(): void
    {
        $today = now()->toDateString();

        if ($this->dateFrom && $this->dateFrom > $today) {
            $this->dateFrom = $today;
        }

        if ($this->dateTo && $this->dateTo > $today) {
            $this->dateTo = $today;
        }

        if ($this->dateFrom && $this->dateTo && $this->dateFrom > $this->dateTo) {
            $this->dateFrom = $this->dateTo;
        }
    }

    private function applyDateFilter($query, string $column)
    {
        $this->clampDates();

        return $query
            ->when($this->dateFrom, fn($q) => $q->whereDate($column, '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate($column, '<=', $this->dateTo));
    }

    private function emptyPaginator(string $pageName): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, $this->perPage, 1, [
            'path' => request()->url(),
            'pageName' => $pageName,
        ]);
    }


    private function getBookingItemCount(int $bookingId): int
    {
        return DB::table('tbl_booking_items')->where('booking_id', $bookingId)->count();
    }

    private function getCombinedDiscountPct(float $zds1, float $zds2, float $zds3): float
    {
        $factor = (1 - $zds1 / 100) * (1 - $zds2 / 100) * (1 - $zds3 / 100);
        return round((1 - $factor) * 100, 4);
    }

    public function viewBooking(int $id): void
    {
        $this->viewBookingData = Booking::with([
            'items:id,booking_id,product_id,item_number,quantity,unit_price,net_price,total_amount,discount_zds1,discount_zds2,discount_zds3',
            'items.product:id,material_code,material_description,brand,unit_of_measure',
            'creator:id,name',
        ])->findOrFail($id);

        $this->viewBookingData->item_count = $this->getBookingItemCount($id);

        if ($this->viewBookingData->relationLoaded('items')) {
            $this->viewBookingData->items->transform(function ($item) {
                $item->combined_disc_pct = $this->getCombinedDiscountPct(
                    (float) ($item->discount_zds1 ?? 0),
                    (float) ($item->discount_zds2 ?? 0),
                    (float) ($item->discount_zds3 ?? 0)
                );

                return $item;
            });
        }

        $this->viewBookingId = $id;
    }

    public function closeView(): void
    {
        $this->viewBookingId = null;
        $this->viewBookingData = null;
    }

    private function bookingSearch($query, string $search): void
    {
        $query->where(function ($sub) use ($search) {
            $sub->where('tbl_bookings.so_number', 'like', "%{$search}%")
                ->orWhere('tbl_bookings.do_number', 'like', "%{$search}%")
                ->orWhere('c.name', 'like', "%{$search}%")
                ->orWhere('c.bp_code', 'like', "%{$search}%");
        });
    }

    private function deletedSearch($query, string $search): void
    {
        $query->where(function ($sub) use ($search) {
            $sub->where('l.action', 'like', "%{$search}%")
                ->orWhere('l.description', 'like', "%{$search}%")
                ->orWhere('l.remarks', 'like', "%{$search}%")
                ->orWhere('b.so_number', 'like', "%{$search}%")
                ->orWhere('b.do_number', 'like', "%{$search}%")
                ->orWhere('c.name', 'like', "%{$search}%")
                ->orWhere('c.bp_code', 'like', "%{$search}%");
        });
    }

    private function bookingSortColumn(): string
    {
        return match ($this->sortField) {
            'so_number'        => 'tbl_bookings.so_number',
            'do_number'        => 'tbl_bookings.do_number',
            'sold_to_name'     => 'c.name',
            'status'           => 'tbl_bookings.status',
            'items_count'      => 'items_count',
            'transaction_date' => 'tbl_bookings.updated_at',
            default            => 'tbl_bookings.updated_at',
        };
    }

    private function deletedSortColumn(): string
    {
        return match ($this->sortField) {
            'so_number'        => 'b.so_number',
            'do_number'        => 'b.do_number',
            'sold_to_name'     => 'c.name',
            'status'           => 'l.action',
            'transaction_date' => 'l.created_at',
            default            => 'l.created_at',
        };
    }

    private function auditSortColumn(): string
    {
        return match ($this->sortField) {
            'module'           => 'l.module',
            'action'           => 'l.action',
            'user_name'        => 'u.name',
            'so_number'        => 'b.so_number',
            'do_number'        => 'b.do_number',
            'sold_to_name'     => 'c.name',
            'transaction_date' => 'l.created_at',
            default            => 'l.created_at',
        };
    }

    private function deletedLogsQuery()
    {
        return DB::table('tbl_logs as l')
            ->leftJoin('tbl_bookings as b', 'b.id', '=', DB::raw('COALESCE(l.booking_id, l.loggable_id)'))
            ->leftJoin('tbl_customers as c', 'c.id', '=', 'b.customer_id')
            ->whereIn('l.action', ['delete_booking', 'delete_do']);
    }

    public function exportExcel()
    {
        $search = trim($this->search);

        if ($this->tab === 'audit') {
            $rows = DB::table('tbl_logs as l')
                ->leftJoin('tbl_users as u', 'u.id', '=', 'l.performed_by')
                ->leftJoin('tbl_bookings as b', 'b.id', '=', DB::raw('COALESCE(l.booking_id, l.loggable_id)'))
                ->leftJoin('tbl_customers as c', 'c.id', '=', 'b.customer_id')
                ->when($this->dateFrom || $this->dateTo, fn($q) => $this->applyDateFilter($q, 'l.created_at'))
                ->when($search, fn($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('l.action', 'like', "%{$search}%")
                        ->orWhere('l.module', 'like', "%{$search}%")
                        ->orWhere('l.description', 'like', "%{$search}%")
                        ->orWhere('l.remarks', 'like', "%{$search}%")
                        ->orWhere('b.so_number', 'like', "%{$search}%")
                        ->orWhere('b.do_number', 'like', "%{$search}%")
                        ->orWhere('c.bp_code', 'like', "%{$search}%")
                        ->orWhere('c.name', 'like', "%{$search}%")
                        ->orWhere('u.name', 'like', "%{$search}%");
                }))
                ->orderBy($this->auditSortColumn(), $this->sortDirection)
                ->get([
                    'l.created_at',
                    'l.module',
                    'l.action',
                    'b.so_number',
                    'b.do_number',
                    DB::raw('c.bp_code as sold_to'),
                    DB::raw('c.name as sold_to_name'),
                    'u.name as user_name',
                    'l.description',
                    'l.remarks',
                ])
                ->map(fn($r) => [
                    $r->created_at,
                    $r->module,
                    $r->action,
                    $r->so_number,
                    $r->do_number,
                    $r->sold_to,
                    $r->sold_to_name,
                    $r->user_name,
                    $r->description,
                    $r->remarks,
                ]);

            $headings = [
                'Date/Time',
                'Module',
                'Action',
                'SO Number',
                'DO Number',
                'Sold To Code',
                'Sold To Name',
                'User',
                'Description',
                'Remarks',
            ];
        } elseif ($this->tab === 'deleted') {
            $rows = $this->deletedLogsQuery()
                ->when($this->dateFrom || $this->dateTo, fn($q) => $this->applyDateFilter($q, 'l.created_at'))
                ->when($search, fn($q) => $this->deletedSearch($q, $search))
                ->orderBy($this->deletedSortColumn(), $this->sortDirection)
                ->get([
                    'b.so_number',
                    'b.do_number',
                    DB::raw('c.name as sold_to_name'),
                    DB::raw('REPLACE(l.action, "_", " ") as status'),
                    DB::raw('l.created_at as transaction_date'),
                ])
                ->map(fn($r) => [
                    $r->so_number,
                    $r->do_number,
                    $r->sold_to_name,
                    null,
                    ucfirst($r->status),
                    optional($r->transaction_date)->format('Y-m-d H:i:s'),
                ]);

            $headings = ['SO Number', 'DO Number', 'Sold To', 'Items', 'Status', 'Transaction Date'];
        } else {
            $rows = Booking::query()
                ->leftJoin('tbl_customers as c', 'c.id', '=', 'tbl_bookings.customer_id')
                ->withCount('items')
                ->where('tbl_bookings.status', Booking::STATUS_COMPLETED)
                ->when($this->dateFrom || $this->dateTo, fn($q) => $this->applyDateFilter($q, 'tbl_bookings.updated_at'))
                ->when($search, fn($q) => $this->bookingSearch($q, $search))
                ->orderBy($this->bookingSortColumn(), $this->sortDirection)
                ->get([
                    'tbl_bookings.so_number',
                    'tbl_bookings.do_number',
                    'tbl_bookings.status',
                    'tbl_bookings.updated_at',
                    DB::raw('c.bp_code as sold_to'),
                    DB::raw('c.name as sold_to_name'),
                ])
                ->map(fn($b) => [
                    $b->so_number,
                    $b->do_number,
                    $b->sold_to_name,
                    $b->items_count,
                    ucfirst(str_replace('_', ' ', $b->status)),
                    optional($b->updated_at)->format('Y-m-d H:i:s'),
                ]);

            $headings = ['SO Number', 'DO Number', 'Sold To', 'Items', 'Status', 'Transaction Date'];
        }

        $export = new class($rows, $headings) implements FromCollection, WithHeadings, ShouldAutoSize {
            public function __construct(private $rows, private array $headings) {}
            public function collection() { return $this->rows; }
            public function headings(): array { return $this->headings; }
        };

        return Excel::download($export, 'history-' . $this->tab . '-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function render()
    {
        $search = trim($this->search);

        $completed = $this->emptyPaginator('completedPage');
        $deleted   = $this->emptyPaginator('deletedPage');
        $logs      = $this->emptyPaginator('logsPage');

        if ($this->tab === 'completed') {
            $completed = Booking::query()
                ->leftJoin('tbl_customers as c', 'c.id', '=', 'tbl_bookings.customer_id')
                ->with([
                    'picklists' => fn($q) => $q
                        ->latest()
                        ->select('id', 'booking_id')
                        ->limit(1)
                ])
                ->withCount('items')
                ->where('tbl_bookings.status', Booking::STATUS_COMPLETED)
                ->when($this->dateFrom || $this->dateTo, fn($q) => $this->applyDateFilter($q, 'tbl_bookings.updated_at'))
                ->when($search, fn($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('tbl_bookings.so_number', 'like', "%{$search}%")
                        ->orWhere('tbl_bookings.do_number', 'like', "%{$search}%")
                        ->orWhere('c.bp_code', 'like', "%{$search}%")
                        ->orWhere('c.name', 'like', "%{$search}%");
                }))
                ->orderBy($this->bookingSortColumn(), $this->sortDirection)
                ->simplePaginate(
                    $this->perPage,
                    [
                        'tbl_bookings.id',
                        'tbl_bookings.so_number',
                        'tbl_bookings.do_number',
                        'tbl_bookings.status',
                        'tbl_bookings.updated_at',
                        DB::raw('c.bp_code as sold_to'),
                        DB::raw('c.name as sold_to_name'),
                    ],
                    'completedPage'
                );
        }

        if ($this->tab === 'deleted') {
            $deleted = $this->deletedLogsQuery()
                ->when($this->dateFrom || $this->dateTo, fn($q) => $this->applyDateFilter($q, 'l.created_at'))
                ->when($search, fn($q) => $this->deletedSearch($q, $search))
                ->orderBy($this->deletedSortColumn(), $this->sortDirection)
                ->simplePaginate(
                    $this->perPage,
                    [
                        'l.id',
                        DB::raw('b.id as booking_id'),
                        'b.so_number',
                        'b.do_number',
                        DB::raw('c.bp_code as sold_to'),
                        DB::raw('c.name as sold_to_name'),
                        DB::raw('REPLACE(l.action, "_", " ") as status'),
                        DB::raw('l.created_at as deleted_at'),
                    ],
                    'deletedPage'
                );
        }

        if ($this->tab === 'audit') {
            $logs = DB::table('tbl_logs as l')
                ->leftJoin('tbl_users as u', 'u.id', '=', 'l.performed_by')
                ->leftJoin('tbl_bookings as b', 'b.id', '=', DB::raw('COALESCE(l.booking_id, l.loggable_id)'))
                ->leftJoin('tbl_customers as c', 'c.id', '=', 'b.customer_id')
                ->when($this->dateFrom || $this->dateTo, fn($q) => $this->applyDateFilter($q, 'l.created_at'))
                ->when($search, fn($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('l.action', 'like', "%{$search}%")
                        ->orWhere('l.module', 'like', "%{$search}%")
                        ->orWhere('l.description', 'like', "%{$search}%")
                        ->orWhere('l.remarks', 'like', "%{$search}%")
                        ->orWhere('b.so_number', 'like', "%{$search}%")
                        ->orWhere('b.do_number', 'like', "%{$search}%")
                        ->orWhere('c.bp_code', 'like', "%{$search}%")
                        ->orWhere('c.name', 'like', "%{$search}%")
                        ->orWhere('u.name', 'like', "%{$search}%");
                }))
                ->orderBy($this->auditSortColumn(), $this->sortDirection)
                ->simplePaginate(
                    $this->perPage,
                    [
                        'l.id',
                        'l.action',
                        'l.module',
                        'l.description',
                        'l.remarks',
                        'l.created_at',
                        'u.name as user_name',
                        'b.so_number',
                        'b.do_number',
                        DB::raw('c.bp_code as sold_to'),
                        DB::raw('c.name as sold_to_name'),
                    ],
                    'logsPage'
                );
        }

        return view('livewire.history.history-list', [
            'completed' => $completed,
            'deleted'   => $deleted,
            'logs'      => $logs,
            'viewBooking' => $this->viewBookingData,
        ])->layout('layouts.app', ['title' => 'History']);
    }
}
