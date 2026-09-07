<?php

namespace App\Http\Livewire\Document;

use App\Models\Booking;
use App\Models\DeliveryDocument;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Livewire\Component;
use Livewire\WithPagination;

class DocumentList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterType = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    public string $readySearch = '';
    public int $readyPerPage = 10;
    protected $queryString = [
        'search' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterType' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'perPage' => ['except' => 10],
        'sortField' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    protected array $sortableFields = [
        'document_number',
        'type',
        'so_number',
        'do_number',
        'status',
        'created_at',
    ];

    public function updatedReadySearch(): void
    {
        $this->resetPage('readyPage');
    }

    public function updatedReadyPerPage(): void
    {
        $this->resetPage('readyPage');
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedFilterStatus(): void { $this->resetPage(); }
    public function updatedFilterType(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->clampDates(); $this->resetPage(); }
    public function updatedDateTo(): void { $this->clampDates(); $this->resetPage(); }
    public function updatedPerPage(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->filterStatus = '';
        $this->filterType = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->perPage = 10;
        $this->sortField = 'created_at';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function previousPage($pageName = 'page')
    {
        $page = $this->getPage($pageName);
        if ($page > 1) {
            $this->setPage($page - 1, $pageName);
        }
    }

    public function nextPage($pageName = 'page')
    {
        $this->setPage($this->getPage($pageName) + 1, $pageName);
    }

    public function gotoPage($page, $pageName = 'page')
    {
        $this->setPage((int) $page, $pageName);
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

    private function applyDateFilter($query, string $column = 'created_at')
    {
        $this->clampDates();

        return $query
            ->when($this->dateFrom, fn($q) => $q->whereDate($column, '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate($column, '<=', $this->dateTo));
    }

    private function baseDocumentsQuery()
    {
        $search = trim($this->search);

        return DeliveryDocument::withoutGlobalScope(SoftDeletingScope::class)
            ->when($search, fn($q) => $q->where(function ($query) use ($search) {
                $query->where('document_number', 'like', "%{$search}%")
                    ->orWhere('do_number', 'like', "%{$search}%")
                    ->orWhere('so_number', 'like', "%{$search}%");
            }))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterType, fn($q) => $q->where('type', $this->filterType))
            ->when($this->dateFrom || $this->dateTo, fn($q) => $this->applyDateFilter($q, 'created_at'));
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

            $booking->update([
                'status'       => Booking::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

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

    public function exportExcel()
    {
        $rows = $this->baseDocumentsQuery()
            ->with('booking')
            ->orderBy($this->sortField, $this->sortDirection)
            ->get([
                'document_number',
                'type',
                'so_number',
                'do_number',
                'sold_to',
                'total_amount',
                'status',
                'created_at',
                'booking_id',
            ])
            ->map(fn($doc) => [
                $doc->document_number,
                $doc->type === 'deliverable' ? 'SO' : 'DR',
                $doc->so_number,
                $doc->do_number,
                $doc->sold_to,
                $doc->total_amount,
                ucfirst($doc->status),
                optional($doc->created_at)->format('Y-m-d H:i:s'),
            ]);

        $headings = [
            'Document Number',
            'Type',
            'SO Number',
            'DO Number',
            'Sold To',
            'Total Amount',
            'Status',
            'Created At',
        ];

        $export = new class($rows, $headings) implements FromCollection, WithHeadings, ShouldAutoSize {
            public function __construct(private $rows, private array $headings) {}
            public function collection() { return $this->rows; }
            public function headings(): array { return $this->headings; }
        };

        return Excel::download($export, 'documents-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function render()
    {
        $readySearch = trim($this->readySearch);

        $readyBookings = Booking::with(['items', 'picklists'])
            ->whereIn('status', [Booking::STATUS_PICKLISTED, Booking::STATUS_IN_QUEUE])
            ->whereHas('picklists')
            ->when($readySearch, function ($query) use ($readySearch) {
                $query->where(function ($q) use ($readySearch) {
                    $q->where('so_number', 'like', "%{$readySearch}%")
                    ->orWhere('do_number', 'like', "%{$readySearch}%");
                });
            })
            ->orderByDesc('updated_at')
            ->paginate($this->readyPerPage, ['*'], 'readyPage');

        $documents = $this->baseDocumentsQuery()
            ->with(['booking', 'picklist', 'generator'])
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        $visibleSoNumbers = $readyBookings->getCollection()->pluck('so_number')
            ->merge($documents->getCollection()->pluck('so_number'))
            ->filter()
            ->unique()
            ->values();

        $poaIdsBySoNumber = $visibleSoNumbers->isEmpty()
            ? collect()
            : DB::table('tbl_poa as p')
                ->join('tbl_replacements as r', 'r.id', '=', 'p.replacement_id')
                ->whereIn('r.so_number', $visibleSoNumbers)
                ->where('p.is_active', true)
                ->orderByDesc('p.id')
                ->get(['p.id', 'r.so_number'])
                ->unique('so_number')
                ->pluck('id', 'so_number');

        return view('livewire.document.document-list', compact('documents', 'readyBookings', 'poaIdsBySoNumber'))
            ->layout('layouts.app', ['title' => 'Document Generation']);
    }
}
