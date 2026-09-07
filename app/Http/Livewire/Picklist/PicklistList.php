<?php

namespace App\Http\Livewire\Picklist;

use App\Models\Picklist;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Livewire\Component;
use Livewire\WithPagination;

class PicklistList extends Component
{
    use WithPagination;

    // Sorting and pagination properties
    public string $search = '';
    public string $filterStatus = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    
    protected $queryString = [
        'search' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'perPage' => ['except' => 10],
        'sortField' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    public ?int $printId = null;

    // Delete DO modal
    public bool    $showDeleteDOModal = false;
    public ?int    $deleteDOPicklistId = null;
    public string  $deleteDORemarks  = '';

    public bool $showDeleteBookingModal = false;
    public ?int $deleteBookingPicklistId = null;
    public string $deleteBookingRemarks = '';

    // Define sortable fields
    protected array $sortableFields = [
        'picklist_number', 'do_number', 'so_number', 'status', 'created_at'
    ];

    // Reset pagination when filters change
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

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

    public function updatedDateFrom(): void { $this->clampDates(); $this->resetPage(); }
    public function updatedDateTo(): void { $this->clampDates(); $this->resetPage(); }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }



    private function clampDates(): void
    {
        $today = now()->toDateString();
        if ($this->dateFrom && $this->dateFrom > $today) $this->dateFrom = $today;
        if ($this->dateTo && $this->dateTo > $today) $this->dateTo = $today;
        if ($this->dateFrom && $this->dateTo && $this->dateFrom > $this->dateTo) {
            $this->dateFrom = $this->dateTo;
        }
    }

    private function picklistsQuery()
    {
        $this->clampDates();
        return DB::table('v_picklist_list')
            ->where('status', '<>', Picklist::STATUS_COMPLETED)
            ->when($this->search, fn($q) =>
                $q->where(function($query) {
                    $query->where('picklist_number', 'like', "%{$this->search}%")
                        ->orWhere('do_number', 'like', "%{$this->search}%")
                        ->orWhere('so_number', 'like', "%{$this->search}%")
                        ->orWhere('sold_to_name', 'like', "%{$this->search}%");
                })
            )
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->dateFrom, fn($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('created_at', '<=', $this->dateTo));
    }

    public function exportExcel()
    {
        $sort = $this->sortField === 'so_number' ? 'so_number' : $this->sortField;
        $rows = $this->picklistsQuery()
            ->orderBy($sort, $this->sortDirection)
            ->get(['picklist_number','do_number','so_number','sold_to_name','item_count','status','created_at'])
            ->map(fn($p) => [$p->picklist_number, $p->do_number, $p->so_number, $p->sold_to_name, $p->item_count, ucfirst($p->status), optional(\Carbon\Carbon::parse($p->created_at))->format('Y-m-d H:i:s')]);

        $export = new class($rows) implements FromCollection, WithHeadings, ShouldAutoSize {
            public function __construct(private $rows) {}
            public function collection() { return $this->rows; }
            public function headings(): array { return ['Picklist Number','DO Number','SO Number','Sold To','Items','Status','Created At']; }
        };

        return Excel::download($export, 'all-picklists-' . now()->format('Ymd-His') . '.xlsx');
    }

    // Clear all filters
    public function clearFilters(): void
    {
        $this->search = '';
        $this->filterStatus = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->perPage = 10;
        $this->sortField = 'created_at';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    // Pagination methods
    public function previousPage()
    {
        $page = $this->getPage();
        if ($page > 1) $this->setPage($page - 1);
    }

    public function nextPage()
    {
        $this->setPage($this->getPage() + 1);
    }

    public function gotoPage($page)
    {
        $this->setPage($page);
    }

    // Sorting method
    public function sortBy(string $field): void
    {
        if (!in_array($field, $this->sortableFields)) {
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

    public function printPicklist(int $id): void
    {
        $picklist = Picklist::findOrFail($id);
        $picklist->update(['status' => Picklist::STATUS_PRINTED, 'printed_at' => now()]);
        $this->printId = $id;

        // Dispatch browser event to trigger print dialog
        $this->dispatchBrowserEvent('print-picklist', ['id' => $id]);
    }

    public function confirmDeleteDO(int $id): void
    {
        $this->deleteDOPicklistId = $id;
        $this->deleteDORemarks    = '';
        $this->showDeleteDOModal  = true;
    }

    public function closeDeleteDOModal(): void
    {
        $this->showDeleteDOModal  = false;
        $this->deleteDOPicklistId = null;
        $this->deleteDORemarks    = '';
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
                // Cancel any picklists still active on this booking
                $this->booking->picklists()
                    ->where('status', '!=', 'cancelled')
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);

                // Null the DO and reset booking to Booked so Sales Admin can edit again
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

    private function canDeleteBooking(): bool
    {
        $role = Auth::user()?->role?->slug;

        return in_array($role, ['admin', 'dpc'], true);
    }

    public function confirmDeleteBooking(int $id): void
    {
        if (!$this->canDeleteBooking()) {
            abort(403);
        }

        $this->deleteBookingPicklistId = $id;
        $this->deleteBookingRemarks = '';
        $this->showDeleteBookingModal = true;
    }

    public function closeDeleteBookingModal(): void
    {
        $this->showDeleteBookingModal = false;
        $this->deleteBookingPicklistId = null;
        $this->deleteBookingRemarks = '';
    }

    public function deleteBooking(): void
    {
        if (!$this->canDeleteBooking()) {
            abort(403);
        }

        if (empty(trim($this->deleteBookingRemarks))) {
            $this->addError('deleteBookingRemarks', 'Remarks are required.');
            return;
        }

        try {
            DB::beginTransaction();

            $picklist = Picklist::with('booking')->find($this->deleteBookingPicklistId);

            if (!$picklist || !$picklist->booking) {
                throw new \Exception('Booking not found.');
            }

            $booking = $picklist->booking;

            try {
                AuditLog::picklist(
                    picklistId: $picklist->id,
                    bookingId: $booking->id,
                    action: 'delete_booking',
                    description: "Booking {$booking->so_number} deleted via picklist {$picklist->picklist_number}.",
                    remarks: trim($this->deleteBookingRemarks)
                );
            } catch (\Exception $logEx) {}

            // Deletes tbl_bookings.
            // tbl_booking_items and tbl_picklists should delete automatically
            // because your DB foreign keys use ON DELETE CASCADE.
            $booking->delete();

            DB::commit();

            $this->closeDeleteBookingModal();
            $this->resetPage();

            session()->flash('success', 'Booking deleted successfully, including booking items and related picklist/DO.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Failed: ' . $e->getMessage());
        }
    }

    public function render()
    {
        $query = $this->picklistsQuery()
            ->orderBy(
                $this->sortField === 'so_number' ? 'so_number' : $this->sortField,
                $this->sortDirection
            );

        $paginated = $query->paginate($this->perPage);

        // Determine which picklists on the current page already have PGI
        $ids = collect($paginated->items())->pluck('id')->filter()->all();
        $pgiPicklistIds = [];
        if (!empty($ids)) {
            $pgiPicklistIds = Pgi::whereIn('picklist_id', $ids)->pluck('picklist_id')->all();
        }

        return view('livewire.picklist.picklist-list', [
            'picklists' => $paginated,
            'pgiPicklistIds' => $pgiPicklistIds,
        ])->layout('layouts.app', ['title' => 'Picklists']);
    }
}