<?php

namespace App\Http\Livewire\Document;

use App\Models\Booking;
use App\Models\DeliveryDocument;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class DocumentList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterType = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    protected array $sortableFields = [
        'document_number',
        'type',
        'so_number',
        'do_number',
        'status',
        'created_at',
    ];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedFilterStatus(): void { $this->resetPage(); }
    public function updatedFilterType(): void { $this->resetPage(); }
    public function updatedPerPage(): void { $this->resetPage(); }

    // public function clearFilters(): void
    // {
    //     $this->search = '';
    //     $this->filterStatus = '';
    //     $this->filterType = '';
    //     $this->perPage = 10;
    //     $this->sortField = 'created_at';
    //     $this->sortDirection = 'desc';
    //     $this->resetPage();
    // }

    public function previousPage()
    {
        $page = $this->getPage();
        if ($page > 1) {
            $this->setPage($page - 1);
        }
    }

    public function nextPage()
    {
        $this->setPage($this->getPage() + 1);
    }

    public function gotoPage($page)
    {
        $this->setPage($page);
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

    public function generateDocuments(int $bookingId): void
    {
        $booking = Booking::with(['items', 'picklists'])->findOrFail($bookingId);
        $picklist = $booking->picklists()->latest()->first();

        DB::transaction(function () use ($booking, $picklist) {
            $totalAmount = $booking->items->sum('total_amount');

            DeliveryDocument::create([
                'document_number' => DeliveryDocument::generateNumber(DeliveryDocument::TYPE_DELIVERABLE),
                'booking_id'      => $booking->id,
                'picklist_id'     => $picklist?->id,
                'type'            => DeliveryDocument::TYPE_DELIVERABLE,
                'do_number'       => $booking->do_number,
                'so_number'       => $booking->so_number,
                'sold_to'         => $booking->sold_to,
                'ship_to'         => $booking->ship_to,
                'total_amount'    => $totalAmount,
                'generated_by'    => Auth::id(),
                'status'          => DeliveryDocument::STATUS_GENERATED,
            ]);

            DeliveryDocument::create([
                'document_number' => DeliveryDocument::generateNumber(DeliveryDocument::TYPE_DR),
                'booking_id'      => $booking->id,
                'picklist_id'     => $picklist?->id,
                'type'            => DeliveryDocument::TYPE_DR,
                'do_number'       => $booking->do_number,
                'so_number'       => $booking->so_number,
                'sold_to'         => $booking->sold_to,
                'ship_to'         => $booking->ship_to,
                'total_amount'    => $totalAmount,
                'generated_by'    => Auth::id(),
                'status'          => DeliveryDocument::STATUS_GENERATED,
            ]);

            $booking->update(['status' => Booking::STATUS_COMPLETED]);

            if ($picklist) {
                $picklist->update(['status' => 'completed']);
            }

            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::where('is_active', true)->get(),
                new \App\Notifications\BookingCompletedNotification($booking)
            );
        });

        session()->flash('success', "Documents generated for SO# {$booking->so_number}.");
        $this->resetPage();
    }

    public function markPrinted(int $docId): void
    {
        $doc = DeliveryDocument::withoutGlobalScope(SoftDeletingScope::class)->findOrFail($docId);

        $doc->update([
            'status'     => DeliveryDocument::STATUS_PRINTED,
            'printed_at' => now(),
        ]);

        $this->dispatchBrowserEvent('print-document', [
            'id'   => $docId,
            'type' => $doc->type,
        ]);
    }

    public function markExported(int $docId): void
    {
        $doc = DeliveryDocument::withoutGlobalScope(SoftDeletingScope::class)->findOrFail($docId);

        $doc->update([
            'status'      => DeliveryDocument::STATUS_EXPORTED,
            'exported_at' => now(),
        ]);

        $allDone = DB::table('tbl_delivery_documents')
            ->where('booking_id', $doc->booking_id)
            ->whereIn('status', [
                DeliveryDocument::STATUS_EXPORTED,
                DeliveryDocument::STATUS_COMPLETED,
            ])
            ->count();

        if ($allDone >= 2 && $doc->booking) {
            $doc->booking->update(['status' => Booking::STATUS_COMPLETED]);
        }

        \Illuminate\Support\Facades\Notification::send(
            \App\Models\User::role('sales_admin')->get(),
            new \App\Notifications\DocumentExportedNotification($doc)
        );

        session()->flash('success', 'Document marked as exported.');
        $this->resetPage();
    }

    public function render()
    {
        $readyBookings = Booking::with(['items', 'picklists'])
            ->whereIn('status', [Booking::STATUS_PICKLISTED, Booking::STATUS_IN_QUEUE])
            ->whereHas('picklists')
            ->orderByDesc('updated_at')
            ->get();

        $documents = DeliveryDocument::withoutGlobalScope(SoftDeletingScope::class)
            ->with(['booking', 'picklist', 'generator'])
            ->when($this->search, fn($q) => $q->where(function ($query) {
                $query->where('document_number', 'like', "%{$this->search}%")
                    ->orWhere('do_number', 'like', "%{$this->search}%")
                    ->orWhere('so_number', 'like', "%{$this->search}%");
            }))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterType, fn($q) => $q->where('type', $this->filterType))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.document.document-list', compact('documents', 'readyBookings'))
            ->layout('layouts.app', ['title' => 'Document Generation']);
    }
}