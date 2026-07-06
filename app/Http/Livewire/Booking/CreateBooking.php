<?php

namespace App\Http\Livewire\Booking;

use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class CreateBooking extends Component
{
    use WithPagination;

    // Sorting and pagination properties
    public array $selectedIds = [];
    public bool $selectAll = false;
    public bool $confirmModal = false;
    public bool $booked = false;
    public int $bookedCount = 0;

    // Filters
    public string $searchDr = '';
    public string $filterPillar = '';
    public int $perPage = 15;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Define sortable fields
    protected array $sortableFields = [
        'so_number', 'do_number', 'pillar', 'sold_to', 
        'storage_location', 'status', 'created_at'
    ];

    protected $listeners = ['uploadCompleted' => '$refresh'];

    // Reset pagination when filters change
    public function updatedSearchDr(): void
    {
        $this->resetPage();
    }

    public function updatedFilterPillar(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    // Sorting method
    public function sortBy(string $field): void
    {
        // Check if field is sortable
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

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->getPendingBookings()->pluck('id')->map(fn($id) => (string)$id)->toArray();
        } else {
            $this->selectedIds = [];
        }
    }

    public function openConfirmModal(): void
    {
        if (empty($this->selectedIds)) {
            session()->flash('error', 'Please select at least one booking.');
            return;
        }
        $this->confirmModal = true;
    }

    public function confirmBooking(): void
    {
        $this->authorize();

        $bookings = Booking::whereIn('id', $this->selectedIds)
            ->where('status', Booking::STATUS_PENDING)
            ->get();

        $count = 0;
        foreach ($bookings as $booking) {
            $booking->update([
                'status' => Booking::STATUS_BOOKED,
                'booked_at' => now(),
            ]);
            $count++;
        }

        $this->confirmModal = false;
        $this->selectedIds = [];
        $this->selectAll = false;
        $this->booked = true;
        $this->bookedCount = $count;

        session()->flash('success', "{$count} booking(s) confirmed successfully and added to Warehouse queue.");
    }

    public function cancelModal(): void
    {
        $this->confirmModal = false;
    }

    private function authorize(): void
    {
        abort_unless(Auth::user()->isSalesAdmin(), 403, 'Unauthorized.');
    }

    private function getPendingBookings()
    {
        return Booking::with(['items', 'creator'])
            ->where('status', Booking::STATUS_PENDING)
            ->when($this->searchDr, fn($q) => $q->where(function($query) {
                $query->where('so_number', 'like', "%{$this->searchDr}%")
                    ->orWhere('do_number', 'like', "%{$this->searchDr}%")
                    ->orWhere('sold_to', 'like', "%{$this->searchDr}%")
                    ->orWhere('sold_to_name', 'like', "%{$this->searchDr}%");
            }))
            ->when($this->filterPillar, fn($q) => $q->where('pillar', $this->filterPillar))
            ->orderBy($this->sortField, $this->sortDirection);
    }

    public function render()
    {
        abort_unless(Auth::user()->isSalesAdmin(), 403);

        $pendingBookings = $this->getPendingBookings()->paginate($this->perPage);

        return view('livewire.booking.create-booking', [
            'pendingBookings' => $pendingBookings,
        ])->layout('layouts.app', ['title' => 'Create Booking']);
    }

    /**
     * Reset the form and start a new sales document
     */
    public function createAnother(): void
    {
        // Reset step and flags
        $this->step = 1;
        $this->created = false;
        $this->createdBookingId = null;
        
        // Reset order type and document numbers
        $this->order_type = 'XFRO';
        $this->manual_so_number = '';
        $this->manual_do_number = '';
        
        // Reset organizational data
        $this->sales_organization = '1XXX';
        $this->division = '';
        $this->sales_office = '';
        $this->pillar = '20';
        
        // Reset customer data
        $this->sold_to = '';
        $this->sold_to_name = '';
        $this->sold_to_search = '';
        $this->ship_to = '';
        $this->customer_reference = '';
        $this->customer_reference_date = '';
        $this->storage_location = '1001';
        $this->notes = '';
        
        // Reset items
        $this->items = [];
        
        // Reset current item form
        $this->item_material_search = '';
        $this->item_material_code = '';
        $this->item_description = '';
        $this->item_qty = '1';
        $this->item_uom = 'PC';
        $this->item_unit_price = '0';
        $this->item_storage_loc = '1001';
        $this->item_zds1 = '0';
        $this->item_zds2 = '0';
        $this->item_zds3 = '0';
        $this->item_discount_record = null;
        
        // Reset suggestions
        $this->showCustSuggest = false;
        $this->customerSuggestions = [];
        $this->showMatSuggest = false;
        $this->materialSuggestions = [];
        
        // Clear validation errors
        $this->resetErrorBag();
        
        // Reset pagination if using any
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
        
        // Flash a success message
        session()->flash('message', 'Ready to create another sales document.');
    }
}