<?php

namespace App\Http\Livewire\Aging;

use App\Imports\AgingImport;
use App\Models\Aging;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Pillar;
use App\Models\UploadBatch;
use App\Services\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

class AgingList extends Component
{
    use WithPagination, WithFileUploads;

    public string $search = '';
    public string $filterBucket = '';
    public string $filterPillar = '';
    public string $filterSource = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 20;
    public string $sortField = 'days_over';
    public string $sortDirection = 'desc';

    // View-details modal
    public ?int $viewId = null;

    // Manual input form
    public bool $showForm = false;
    public ?int $editId = null;

    /**
     * bp_code / customer_id / customer_name / pillar_id / salesman_name are
     * NEVER free-typed. They only ever come from picking a completed booking
     * or a Customer master record via partySearch below, and are rendered
     * read-only in the form (see $partyLocked). Every other column is a
     * manual input, matching the aging_1XX_as_of_*.xlsx report layout.
     */
    public array $form = [
        'bp_code' => '', 'customer_id' => null, 'customer_name' => '', 'pillar_id' => '', 'salesman_name' => '',
        'special_gl' => '', 'invoice_no' => '', 'invoice_date' => '',
        'terms_days' => 30, 'remaining_amount' => '', 'original_invoice_amount' => '',
        'profit_center' => '', 'profit_center_desc' => '',
        'salesman_code' => '', 'team' => '', 'assignment_field' => '', 'company_code' => '',
        'original_invoice' => '', 'orig_invoice_date' => '', 'delivery_order_no' => '',
        'text_remarks' => '', 'reference' => '', 'entry' => '',
        'booking_id' => null,
    ];

    /** True once bp_code/customer/pillar/salesman have been resolved from a booking or customer pick. */
    public bool $partyLocked = false;

    // Party (customer / completed booking) search — same pattern as Create Picklist's
    // DO/SO search, but scoped to COMPLETED bookings only (plus a Customer-master
    // fallback for AR items that don't have a booking at all).
    public string $partySearch = '';
    public array $partySuggestions = [];
    public bool $showPartySuggest = false;

    // Excel import
    public $importFile = null;
    public bool $showImportModal = false;
    // Confirm tag-as-delivered modal
    public ?int $confirmDeliverId = null;
    public string $editSource = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'filterBucket' => ['except' => ''],
        'filterPillar' => ['except' => ''],
        'filterSource' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'perPage' => ['except' => 20],
        'sortField' => ['except' => 'days_over'],
        'sortDirection' => ['except' => 'desc'],
    ];

    /** Columns on v_aging_detail that are safe to sort by from the column headers. */
    protected array $sortableFields = [
        'bp_code',
        'customer_name',
        'invoice_no',
        'invoice_date',
        'terms_days',
        'days_over',
        'aging_bucket',
        'remaining_amount',
        'original_invoice_amount',
    ];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedFilterBucket(): void { $this->resetPage(); }
    public function updatedFilterPillar(): void { $this->resetPage(); }
    public function updatedFilterSource(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->clampDates(); $this->resetPage(); }
    public function updatedDateTo(): void { $this->clampDates(); $this->resetPage(); }
    public function updatedPerPage(): void { $this->resetPage(); }

    /**
     * Sorts by the clicked column header. Clicking the currently-sorted
     * column flips direction; clicking a new column sorts it ascending.
     * Mirrors DocumentList::sortBy().
     */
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
        $this->filterBucket = '';
        $this->filterPillar = '';
        $this->filterSource = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->perPage = 20;
        $this->sortField = 'days_over';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    /**
     * Keeps the date-range inputs sane: neither end can sit in the future,
     * and "from" can't be after "to". Unlike Document Generation, the range
     * is NOT defaulted to "today" on mount — aging invoices are almost
     * always in the past, so an empty range (no date filter) is the useful
     * default here.
     */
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

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function mount(): void
    {
        abort_unless(Auth::user()->can('view-aging'), 403);

        $today = now()->toDateString();

        if ($this->dateFrom === '') {
            $this->dateFrom = $today;
        }

        if ($this->dateTo === '') {
            $this->dateTo = $today;
        }
    }


    public function openEdit(int $id): void
    {
        $row = Aging::findOrFail($id);

        $this->editId = $id;
        $this->editSource = $row->source; // drives which fields stay locked in the form
        $this->partySearch = '';
        $this->partySuggestions = [];
        $this->showPartySuggest = false;
        // Identity fields (bp_code/customer/pillar/salesman) were resolved once —
        // when this record was created, synced from a completed booking, or
        // imported — they stay locked here, same as before.
        $this->partyLocked = true;
        $this->form = [
            'bp_code' => $row->bp_code, 'customer_id' => $row->customer_id, 'customer_name' => $row->customer_name,
            'pillar_id' => $row->pillar_id, 'salesman_name' => $row->salesman_name,
            'special_gl' => $row->special_gl, 'invoice_no' => $row->invoice_no,
            'invoice_date' => optional($row->invoice_date)->format('Y-m-d'),
            'terms_days' => $row->terms_days, 'remaining_amount' => $row->remaining_amount,
            'original_invoice_amount' => $row->original_invoice_amount,
            'profit_center' => $row->profit_center, 'profit_center_desc' => $row->profit_center_desc,
            'salesman_code' => $row->salesman_code, 'team' => $row->team,
            'assignment_field' => $row->assignment_field, 'company_code' => $row->company_code,
            'original_invoice' => $row->original_invoice,
            'orig_invoice_date' => optional($row->orig_invoice_date)->format('Y-m-d'),
            'delivery_order_no' => $row->delivery_order_no,
            'text_remarks' => $row->text_remarks, 'reference' => $row->reference, 'entry' => $row->entry,
            'booking_id' => $row->booking_id,
        ];
        $this->showForm = true;
    }

    public function resetForm(): void
    {
        $this->editId = null;
        $this->partyLocked = false;
        $this->partySearch = '';
        $this->partySuggestions = [];
        $this->showPartySuggest = false;
        $this->form = [
            'bp_code' => '', 'customer_id' => null, 'customer_name' => '', 'pillar_id' => '', 'salesman_name' => '',
            'special_gl' => '', 'invoice_no' => '', 'invoice_date' => '',
            'terms_days' => 30, 'remaining_amount' => '', 'original_invoice_amount' => '',
            'profit_center' => '', 'profit_center_desc' => '',
            'salesman_code' => '', 'team' => '', 'assignment_field' => '', 'company_code' => '',
            'original_invoice' => '', 'orig_invoice_date' => '', 'delivery_order_no' => '',
            'text_remarks' => '', 'reference' => '', 'entry' => '',
            'booking_id' => null,
        ];
    }

    /**
     * Party search — as-you-type, same UX as Create Picklist's DO/SO search.
     * Scoped to COMPLETED bookings only (this Add form is for AR against
     * bookings that are already completed), with a Customer-master fallback
     * for AR items that were never a booking in this system at all.
     */
    public function updatedPartySearch(): void
    {
        $this->partySuggestions = [];
        $this->showPartySuggest = false;

        $q = trim($this->partySearch);
        if ($q === '' || $this->partyLocked) {
            return;
        }

        $bookings = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_customers as c', 'c.id', '=', 'b.customer_id')
            ->leftJoin('tbl_pillars as pr', 'pr.id', '=', 'b.pillar_id')
            ->where('b.status', Booking::STATUS_COMPLETED)
            ->where(function ($query) use ($q) {
                $query->where('b.so_number', 'like', "%{$q}%")
                    ->orWhere('b.do_number', 'like', "%{$q}%")
                    ->orWhere('c.bp_code', 'like', "%{$q}%")
                    ->orWhere('c.name', 'like', "%{$q}%");
            })
            ->select([
                'b.id', 'b.so_number', 'b.do_number', 'b.completed_at',
                DB::raw('c.bp_code as bp_code'), DB::raw('c.name as customer_name'),
                DB::raw('pr.id as pillar_id'), DB::raw('pr.pillar_name as pillar_name'),
                DB::raw('c.sales_agent_name as salesman_name'),
            ])
            ->limit(6)
            ->get()
            ->map(fn($b) => [
                'type' => 'booking', 'id' => $b->id,
                'label' => "SO {$b->so_number}" . ($b->do_number ? " · DO {$b->do_number}" : ''),
                'sub' => trim(($b->bp_code ?? '') . ' — ' . ($b->customer_name ?? '')),
                'bp_code' => $b->bp_code, 'customer_name' => $b->customer_name,
                'pillar_id' => $b->pillar_id, 'pillar_name' => $b->pillar_name,
                'salesman_name' => $b->salesman_name, 'completed_at' => $b->completed_at,
                'so_number' => $b->so_number, 'do_number' => $b->do_number,
            ]);

        $customers = Customer::query()
            ->where('acct_group', 'Sold-to Party')
            ->where(function ($query) use ($q) {
                $query->where('bp_code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%");
            })
            ->with('pillarRelation')
            ->limit(6)
            ->get()
            ->map(fn($c) => [
                'type' => 'customer', 'id' => $c->id,
                'label' => $c->name,
                'sub' => 'BP ' . $c->bp_code . ' — no linked booking',
                'bp_code' => $c->bp_code, 'customer_name' => $c->name,
                'pillar_id' => $c->pillar_id, 'pillar_name' => $c->pillarRelation?->pillar_name,
                'salesman_name' => $c->sales_agent_name, 'completed_at' => null,
                'so_number' => null, 'do_number' => null,
            ]);

        $this->partySuggestions = $bookings->concat($customers)->take(10)->toArray();
        $this->showPartySuggest = count($this->partySuggestions) > 0;
    }

    public function closePartySuggest(): void
    {
        $this->showPartySuggest = false;
    }

    /**
     * Locks in bp_code / customer_name / pillar_id / salesman_name from the
     * chosen booking or customer. If a completed booking was picked, also
     * pulls the ORIGINAL PRICE straight from that booking's items and links
     * booking_id so the row stays traceable back to it.
     */
    public function selectParty(string $type, int $id): void
    {
        $picked = collect($this->partySuggestions)->first(fn($s) => $s['type'] === $type && $s['id'] === $id);
        if (!$picked) {
            return;
        }

        $this->form['bp_code'] = $picked['bp_code'];
        $this->form['customer_name'] = $picked['customer_name'];
        $this->form['pillar_id'] = $picked['pillar_id'];
        $this->form['salesman_name'] = $picked['salesman_name'];

        if ($type === 'booking') {
            $this->form['booking_id'] = $picked['id'];
            $this->form['customer_id'] = Customer::where('bp_code', $picked['bp_code'])
                ->where('acct_group', 'Sold-to Party')->value('id');

            $originalPrice = DB::table('tbl_booking_items')->where('booking_id', $picked['id'])->sum('total_amount');
            $this->form['original_invoice_amount'] = $originalPrice;
            $this->form['remaining_amount'] = $this->form['remaining_amount'] ?: $originalPrice;
            $this->form['invoice_no'] = $this->form['invoice_no'] ?: $picked['so_number'];
            $this->form['delivery_order_no'] = $this->form['delivery_order_no'] ?: $picked['do_number'];
            if ($picked['completed_at']) {
                $this->form['invoice_date'] = $this->form['invoice_date']
                    ?: \Illuminate\Support\Carbon::parse($picked['completed_at'])->format('Y-m-d');
            }
        } else {
            $this->form['booking_id'] = null;
            $this->form['customer_id'] = $picked['id'];
        }

        $this->partyLocked = true;
        $this->partySearch = '';
        $this->partySuggestions = [];
        $this->showPartySuggest = false;
    }

    /** Unlocks the identity fields so a different booking/customer can be picked (Add only, before saving). */
    public function clearParty(): void
    {
        $this->partyLocked = false;
        $this->form['bp_code'] = '';
        $this->form['customer_id'] = null;
        $this->form['customer_name'] = '';
        $this->form['pillar_id'] = '';
        $this->form['salesman_name'] = '';
        $this->form['booking_id'] = null;
    }

    /**
     * Tags (or re-tags) a row as Delivered. Restarts the Days Over clock
     * immediately from now — see sp_tag_aging_delivered / the migration
     * comment for the business rule.
     */
    // public function tagDelivered(int $id): void
    // {
    //     abort_unless(Auth::user()->can('view-aging'), 403);

    //     $row = Aging::findOrFail($id);
    //     $wasDelivered = $row->is_delivered;
    //     $row->tagAsDelivered(Auth::id());

    //     AuditLog::write(
    //         module: 'aging',
    //         bookingId: $row->booking_id,
    //         picklistId: null,
    //         action: 'tag_aging_delivered',
    //         description: "Aging row for invoice {$row->invoice_no} " . ($wasDelivered ? 're-tagged' : 'tagged') . ' as Delivered — Days Over restarted from now.',
    //         loggableType: 'App\\Models\\Aging',
    //         loggableId: $id,
    //     );

    //     session()->flash('success', $wasDelivered
    //         ? 'Re-tagged as Delivered — Days Over restarted counting live from now.'
    //         : 'Tagged as Delivered — Days Over is now counting live from this moment.');
    // }

    public function tagDelivered(int $id): void
    {
        abort_unless(Auth::user()->can('view-aging'), 403);

        $row = Aging::findOrFail($id);

        if ($row->is_delivered) {
            session()->flash('warning', 'This invoice has already been tagged as delivered.');
            return;
        }

        $row->tagAsDelivered(Auth::id());
        Cache::forget('aging.summary');

        AuditLog::write(
            module: 'aging',
            bookingId: $row->booking_id,
            picklistId: null,
            action: 'tag_aging_delivered',
            description: "Aging row for invoice {$row->invoice_no} tagged as Delivered.",
            loggableType: Aging::class,
            loggableId: $id,
        );

        session()->flash('success', 'Tagged as Delivered successfully.');
    }

    public function save(): void
    {
        $existing = $this->editId ? Aging::find($this->editId) : null;

        // Terms and Delivery Order No. are only ever set once (at creation, or
        // pulled from the booking at sync time) — never editable afterwards,
        // regardless of source. Re-assert here even though the inputs are
        // disabled client-side, since disabled ≠ untamperable.
        if ($existing) {
            $this->form['terms_days'] = $existing->terms_days;
            $this->form['delivery_order_no'] = $existing->delivery_order_no;
        }

        if ($this->form['orig_invoice_date'] === '') {
            $this->form['orig_invoice_date'] = null;
        }

        $this->validate([
            'form.bp_code' => 'required|integer',
            'form.customer_name' => 'required|string',
            'form.invoice_no' => 'required|string|max:50',
            'form.invoice_date' => 'required|date',
            'form.terms_days' => 'required|integer|min:0',
            'form.remaining_amount' => 'required|numeric|min:0',
            'form.orig_invoice_date' => 'nullable|date',
        ]);

        if (!$this->partyLocked) {
            $this->addError('partySearch', 'Search and select a completed booking or customer first.');
            return;
        }

        $customerId = $this->form['customer_id'] ?: Customer::where('bp_code', $this->form['bp_code'])
            ->where('acct_group', 'Sold-to Party')->value('id');

        // Keep the row's original source (booking/import/manual) on edit — only
        // brand-new rows created through "Add Manual Record" are SOURCE_MANUAL.
        $sourceForSave = $existing->source ?? Aging::SOURCE_MANUAL;

        $id = Aging::upsertViaProcedure([
            'bp_code'                 => $this->form['bp_code'],
            'customer_id'             => $customerId,
            'customer_name'           => $this->form['customer_name'],
            'invoice_no'              => $this->form['invoice_no'],
            'invoice_date'            => $this->form['invoice_date'],
            'terms_days'              => $this->form['terms_days'],
            'remaining_amount'        => $this->form['remaining_amount'],
            'original_invoice_amount' => $this->form['original_invoice_amount'] ?: $this->form['remaining_amount'],
            'pillar_id'               => $this->form['pillar_id'] ?: null,
            'salesman_name'           => $this->form['salesman_name'],
        ], null, Auth::id(), $sourceForSave);

        Aging::where('id', $id)->update([
            'special_gl'         => $this->form['special_gl'] ?: null,
            'profit_center'      => $this->form['profit_center'] ?: null,
            'profit_center_desc' => $this->form['profit_center_desc'] ?: null,
            'salesman_code'      => $this->form['salesman_code'] ?: null,
            'team'               => $this->form['team'] ?: null,
            'assignment_field'   => $this->form['assignment_field'] ?: null,
            'company_code'       => $this->form['company_code'] ?: null,
            'original_invoice'   => $this->form['original_invoice'] ?: null,
            'orig_invoice_date'  => $this->form['orig_invoice_date'] ?: null,
            'delivery_order_no'  => $this->form['delivery_order_no'] ?: null,
            'text_remarks'       => $this->form['text_remarks'] ?: null,
            'reference'          => $this->form['reference'] ?: null,
            'entry'              => $this->form['entry'] ?: null,
            'booking_id'         => $this->form['booking_id'] ?: null,
        ]);
        Cache::forget('aging.summary');

        AuditLog::write(
            module: 'aging',
            bookingId: null,
            picklistId: null,
            action: $this->editId ? 'update_aging' : 'create_aging',
            description: "Aging row for invoice {$this->form['invoice_no']} " . ($this->editId ? 'updated' : 'created') . " by CMCU.",
            loggableType: 'App\\Models\\Aging',
            loggableId: $id,
        );

        $this->showForm = false;
        $this->resetForm();
        session()->flash('success', 'Aging record saved.');
    }

    public function askTagDelivered(int $id): void
    {
        $this->confirmDeliverId = $id;
    }

    public function cancelTagDelivered(): void
    {
        $this->confirmDeliverId = null;
    }

    public function confirmTagDelivered(): void
    {
        if ($this->confirmDeliverId) {
            $this->tagDelivered($this->confirmDeliverId);
            $this->confirmDeliverId = null;
        }
    }

    public function runImport(): void
    {
        $this->validate(['importFile' => 'required|mimes:xlsx,xls,csv|max:20480']);

        $batch = UploadBatch::create([
            'filename'           => $this->importFile->hashName(),
            'original_filename'  => $this->importFile->getClientOriginalName(),
            'uploaded_by'        => Auth::id(),
            'status'             => 'processing',
        ]);

        $import = new AgingImport($batch, Auth::id());
        Excel::import($import, $this->importFile->getRealPath());

        $batch->update([
            'total_rows'   => $import->validRows + $import->skippedRows,
            'valid_rows'   => $import->validRows,
            'skipped_rows' => $import->skippedRows,
            'failed_rows'  => 0,
            'error_log'    => $import->errors,
            'status'       => 'completed',
            'processed_at' => now(),
        ]);
        Cache::forget('aging.summary');

        DB::statement('CALL sp_recalculate_aging()');

        $this->showImportModal = false;
        $this->importFile = null;
        session()->flash('success', "Imported {$import->validRows} aging row(s), skipped {$import->skippedRows}.");
    }

    /**
     * Re-syncs every completed booking into Aging AR (creates rows for
     * bookings completed since the last sync, refreshes existing ones) and
     * recalculates age/days-over/buckets for everything. Manual "catch up"
     * button — the same work also happens automatically the instant a
     * booking is completed (sp_complete_booking) and hourly via the
     * aging:recalculate schedule / ev_aging_recalculate DB event.
     */
    // public function rebuildFromBookings(): void
    // {
    //     abort_unless(Auth::user()->can('view-aging'), 403);

    //     $bookingIds = DB::table('tbl_bookings')
    //         ->where('status', 'completed')
    //         ->pluck('id');

    //     foreach ($bookingIds as $bookingId) {
    //         DB::statement('CALL sp_sync_aging_from_completed_booking(?, ?)', [
    //             $bookingId,
    //             Auth::id(),
    //         ]);
    //     }

    //     DB::statement('CALL sp_recalculate_aging()');

    //     AuditLog::write(
    //         module: 'aging',
    //         bookingId: null,
    //         picklistId: null,
    //         action: 'sync_aging_from_bookings',
    //         description: 'CMCU re-synced Aging AR from completed bookings.',
    //         loggableType: 'App\\Models\\Aging',
    //         loggableId: null,
    //     );

    //     session()->flash('success', 'Aging AR re-synced from completed bookings.');
    // }

    /**
     * Shared WHERE builder for both the table and the export — search,
     * bucket/pillar/source filters, and the (optional) invoice-date range.
     * Sorting is intentionally NOT applied here so callers can each choose
     * where to hang ->orderBy($this->sortField, $this->sortDirection).
     */
    private function filteredQuery()
    {
        $this->clampDates();

        $query = DB::table('v_aging_detail');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('customer_name', 'like', "%{$this->search}%")
                  ->orWhere('invoice_no', 'like', "%{$this->search}%")
                  ->orWhere('bp_code', 'like', "%{$this->search}%")
                  ->orWhere('so_number', 'like', "%{$this->search}%");
            });
        }
        if ($this->filterBucket !== '') {
            $query->where('aging_bucket', $this->filterBucket);
        }
        if ($this->filterPillar !== '') {
            $query->where('pillar_name', $this->filterPillar);
        }
        if ($this->filterSource !== '') {
            $query->where('source', $this->filterSource);
        }
        if ($this->dateFrom !== '') {
            $query->whereDate('invoice_date', '>=', $this->dateFrom);
        }
        if ($this->dateTo !== '') {
            $query->whereDate('invoice_date', '<=', $this->dateTo);
        }

        return $query;
    }

    /**
     * Exports the currently filtered view in the same column layout as the
     * customer-provided aging_1XX_as_of_*.xlsx report (RAW DATA sheet),
     * with SOURCE / SO NUMBER appended so booking- vs manually-entered rows
     * stay distinguishable in the download.
     */
    public function exportExcel()
    {
        $rows = $this->filteredQuery()->orderBy($this->sortField, $this->sortDirection)->get();

        $data = $rows->map(fn($r) => [
            $r->bp_code,
            $r->customer_name,
            $r->special_gl,
            $r->invoice_no,
            $r->invoice_date,
            $r->terms_days,
            $r->age,
            $r->days_over,
            $r->aging_bucket,
            (float) $r->not_yet_due,
            (float) $r->bucket_1_15,
            (float) $r->bucket_16_30,
            (float) $r->bucket_31_45,
            (float) $r->bucket_46_60,
            (float) $r->bucket_61_plus,
            (float) $r->remaining_amount,
            (float) $r->original_invoice_amount,
            $r->pillar_name,
            $r->profit_center,
            $r->profit_center_desc,
            $r->salesman_code,
            $r->salesman_name,
            $r->team,
            $r->company_code,
            $r->original_invoice,
            $r->orig_invoice_date,
            $r->delivery_order_no,
            $r->is_delivered ? 'Yes' : 'No',
            $r->delivered_at,
            $r->reference,
            $r->entry,
            $r->text_remarks,
            ucfirst($r->source),
            $r->so_number,
            $r->booking_status ? ucfirst(str_replace('_', ' ', $r->booking_status)) : null,
        ]);

        $headings = [
            'CUSTOMER CODE', 'CUSTOMER NAME', 'SPECIAL GL', 'INVOICE / DR NO.', 'INVOICE / DR DATE',
            'TERMS IN DAYS', 'AGE', 'DAYS OVER', 'AGING BUCKET',
            'NOT YET DUE', 'FROM 1 TO 15', 'FROM 16 TO 30', 'FROM 31 TO 45', 'FROM 46 TO 60', 'FROM 61',
            'REMAINING AMOUNT', 'ORIGINAL INVOICE AMOUNT (ORIGINAL PRICE)',
            'PILLAR NAME', 'PROFIT CENTER', 'PROFIT CENTER DESC.', 'SALESMAN CODE', 'SALESMAN', 'TEAM',
            'COMPANY CODE', 'ORIGINAL INVOICE', 'ORIG. INV. DATE', 'DELIVERY ORDER NO.',
            'TAGGED DELIVERED', 'DELIVERED AT', 'REFERENCE', 'ENTRY', 'TEXT',
            'SOURCE', 'SO NUMBER', 'BOOKING STATUS',
        ];

        $export = new class($data, $headings) implements FromCollection, WithHeadings, ShouldAutoSize {
            public function __construct(private $rows, private array $headings) {}
            public function collection() { return $this->rows; }
            public function headings(): array { return $this->headings; }
        };

        AuditLog::write(
            module: 'aging',
            bookingId: null,
            picklistId: null,
            action: 'export_aging',
            description: 'CMCU exported the Aging AR report to Excel.',
            loggableType: 'App\\Models\\Aging',
            loggableId: null,
        );

        return Excel::download($export, 'aging-ar-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function render()
    {
        $rows = $this->filteredQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        $summary = Cache::remember('aging.summary', 30, fn() => DB::table('v_aging_summary')->get());
        $viewRow = $this->viewId ? DB::table('v_aging_detail')->where('id', $this->viewId)->first() : null;
        $confirmDeliverRow = $this->confirmDeliverId ? DB::table('v_aging_detail')->where('id', $this->confirmDeliverId)->first() : null;
        $pillars = Pillar::allList()->sortBy('pillar_name')->values();

        return view('livewire.aging.aging-list', compact('rows', 'summary', 'viewRow', 'confirmDeliverRow', 'pillars'));
    }
}
