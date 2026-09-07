<?php

namespace App\Http\Livewire\Picklist;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Picklist;
use App\Models\PicklistItem;
use App\Services\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CreatePicklist extends Component
{
    public string   $doNumber    = '';
    public ?Booking $booking     = null;
    public bool     $notFound    = false;
    public bool     $created     = false;
    public ?int     $picklistId  = null;
    public string   $notes       = '';
    public bool     $showSuggest = false;
    public int      $itemsPage   = 1;
    public int      $itemsPerPage = 10;

    public array $suggestions = [];

    protected array $rules = [
        'doNumber' => 'required|string|min:1',
        'notes'    => 'nullable|string|max:500',
    ];

    public function updatedDoNumber(): void
    {
        $this->booking   = null;
        $this->notFound  = false;
        $this->created   = false;
        $this->itemsPage = 1;

        $q = trim($this->doNumber);

        // Don't even hit the DB for a 1-2 character query — it would match
        // almost every row anyway and is the most common source of lag
        // while someone is still typing the first few characters.
        if (strlen($q) < 3) {
            $this->suggestions = [];
            $this->showSuggest = false;
            return;
        }

        $this->suggestions = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_customers as sold', 'sold.id', '=', 'b.customer_id')
            ->leftJoin('tbl_customers as ship', 'ship.id', '=', 'b.ship_to_customer_id')
            ->leftJoin('tbl_pillars as pr', 'pr.id', '=', 'b.pillar_id')
            ->where('b.status', Booking::STATUS_BOOKED)
            ->where(function ($query) use ($q) {
                // "starts with" instead of "contains" on the code columns:
                // do_number/so_number/bp_code all already have indexes
                // (bookings_do_number_idx, bookings_so_number_idx,
                // customers_bp_code_idx). A leading "%" wildcard can never
                // use those indexes, forcing a full scan on every keystroke.
                // People type these codes from the start, so prefix search
                // is both correct for this field and index-friendly.
                $query->where('b.do_number', 'like', "{$q}%")
                    ->orWhere('b.so_number', 'like', "{$q}%")
                    ->orWhere('sold.bp_code', 'like', "{$q}%")
                    ->orWhere('ship.bp_code', 'like', "{$q}%")
                    // Customer *names* are genuinely searched mid-string
                    // (e.g. "Hardware" inside "Co Ban Kiat Hardware"), so
                    // those two stay as contains-search.
                    ->orWhere('sold.name', 'like', "%{$q}%")
                    ->orWhere('ship.name', 'like', "%{$q}%");
            })
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('tbl_picklists as pl')
                    ->whereColumn('pl.booking_id', 'b.id')
                    ->where('pl.status', '!=', 'cancelled');
            })
            ->select([
                'b.id',
                'b.do_number',
                'b.so_number',
                DB::raw('pr.pillar_key as pillar'),
                DB::raw('sold.bp_code as sold_to'),
                DB::raw('sold.name as sold_to_name'),
                DB::raw('COALESCE(ship.bp_code, sold.bp_code) as ship_to'),
                DB::raw('COALESCE(ship.name, sold.name) as ship_to_name'),
            ])
            ->limit(8)
            ->get()
            ->map(fn($b) => [
                'do_number'    => $b->do_number,
                'so_number'    => $b->so_number,
                'sold_to'      => $b->sold_to,
                'sold_to_name' => $b->sold_to_name,
                'ship_to'      => $b->ship_to,
                'ship_to_name' => $b->ship_to_name,
                'pillar'       => $b->pillar,
            ])
            ->toArray();

        $this->showSuggest = count($this->suggestions) > 0;
    }

    public function selectSuggestion(string $doNumber): void
    {
        $this->doNumber    = $doNumber;
        $this->suggestions = [];
        $this->showSuggest = false;
        $this->searchBooking();
    }

    public function closeSuggestions(): void
    {
        $this->showSuggest = false;
    }

    private function formatQty($qty): string
    {
        $value = (float) $qty;

        if (floor($value) == $value) {
            return number_format($value, 0);
        }

        return rtrim(rtrim(number_format($value, 3, '.', ','), '0'), '.');
    }

    public function searchBooking(): void
    {
        $this->suggestions = [];
        $this->showSuggest = false;
        $this->booking     = null;
        $this->notFound    = false;
        $this->created     = false;
        $this->itemsPage   = 1;

        $q = trim($this->doNumber);
        if (!$q) return;

        $row = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_customers as sold', 'sold.id', '=', 'b.customer_id')
            ->leftJoin('tbl_customers as ship', 'ship.id', '=', 'b.ship_to_customer_id')
            ->where('b.status', Booking::STATUS_BOOKED)
            ->where(function ($query) use ($q) {
                $query->where('b.do_number', $q)
                    ->orWhere('b.so_number', $q)
                    ->orWhere('sold.bp_code', $q)
                    ->orWhere('sold.name', $q)
                    ->orWhere('ship.bp_code', $q)
                    ->orWhere('ship.name', $q);
            })
            ->select([
                'b.*',
                DB::raw('sold.bp_code as sold_to'),
                DB::raw('sold.name as sold_to_name'),
                DB::raw('COALESCE(ship.bp_code, sold.bp_code) as ship_to'),
                DB::raw('COALESCE(ship.name, sold.name) as ship_to_name'),
                DB::raw('CASE
                    WHEN COALESCE(ship.bp_code, sold.bp_code) = sold.bp_code
                    THEN "same"
                    ELSE "linked"
                END as ship_to_relation'),
                DB::raw('CONCAT_WS(", ", sold.address, sold.city_municipality, sold.province, sold.region, sold.postal_code) as sold_to_address'),
                DB::raw('sold.region as sold_to_region'),
                DB::raw('sold.city_municipality as sold_to_city'),
                DB::raw('sold.province as sold_to_province'),
                DB::raw('CONCAT_WS(", ", ship.address, ship.city_municipality, ship.province, ship.region, ship.postal_code) as ship_to_address'),
                DB::raw('ship.region as ship_to_region'),
                DB::raw('ship.city_municipality as ship_to_city'),
                DB::raw('ship.province as ship_to_province'),
            ])
            ->first();

        if (!$row) {
            $this->notFound = true;
            return;
        }

        $booking = (new Booking)->forceFill((array) $row);
        $booking->exists = true;

        $this->applyBookingCustomerDisplay($booking);

        $existing = Picklist::where('booking_id', $booking->id)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existing) {
            $this->addError('doNumber', "Picklist {$existing->picklist_number} already exists for this Sales Order.");
            return;
        }

        $items = DB::table('tbl_booking_items as bi')
            ->leftJoin('tbl_products as p', 'p.id', '=', 'bi.product_id')
            ->where('bi.booking_id', $booking->id)
            ->select([
                'bi.id',
                'bi.booking_id',
                'bi.item_number',
                'bi.product_id',
                DB::raw('p.material_code as material_code'),
                DB::raw('p.material_description as material_description'),
                DB::raw('COALESCE(p.unit_of_measure, "PC") as unit_of_measure'),
                'bi.quantity',
                'bi.unit_price',
                'bi.net_price',
                'bi.total_amount',
                'bi.storage_location',
            ])
            ->orderBy('bi.item_number')
            ->get();

        $booking->setRelation('items', $items);

        $this->booking = $booking;
        $this->itemsPage = 1;
    }

    public function previousItemsPage(): void
    {
        $this->itemsPage = max(1, $this->itemsPage - 1);
    }

    public function nextItemsPage(): void
    {
        if (!$this->booking) {
            return;
        }

        $totalPages = max(1, (int) ceil($this->booking->items->count() / $this->itemsPerPage));
        $this->itemsPage = min($totalPages, $this->itemsPage + 1);
    }

    public function gotoItemsPage(int $page): void
    {
        if (!$this->booking) {
            $this->itemsPage = 1;
            return;
        }

        $totalPages = max(1, (int) ceil($this->booking->items->count() / $this->itemsPerPage));
        $this->itemsPage = min(max(1, $page), $totalPages);
    }


    private function resolveShipToForSoldTo(Customer $soldTo): ?Customer
    {
        return Customer::where('is_active', true)
            ->where('acct_group', 'Ship-to Party')
            ->where(function ($q) use ($soldTo) {
                $q->where('sold_to_bp_code', $soldTo->bp_code)
                    ->orWhere('bp_code', $soldTo->bp_code);
            })
            ->orderByRaw('CASE WHEN bp_code = ? THEN 0 ELSE 1 END', [$soldTo->bp_code])
            ->orderBy('bp_code')
            ->first();
    }

    private function applyBookingCustomerDisplay(Booking $booking): void
    {
        $soldToBp = $booking->sold_to ?: '';

        if (!$soldToBp && $booking->customer_id) {
            $soldToBp = (string) (Customer::find($booking->customer_id)?->bp_code ?? '');
        }

        $soldToCustomer = null;

        if ($soldToBp !== '') {
            $soldToCustomer = Customer::where('bp_code', $soldToBp)
                ->where('acct_group', 'Sold-to Party')
                ->first();
        }

        if (!$soldToCustomer && $booking->customer_id) {
            $soldToCustomer = Customer::find($booking->customer_id);
        }

        $shipToCustomer = null;

        if ($booking->ship_to_customer_id) {
            $shipToCustomer = Customer::find($booking->ship_to_customer_id);
        }

        if (!$shipToCustomer && $booking->ship_to) {
            $shipToCustomer = Customer::where('bp_code', $booking->ship_to)
                ->where('acct_group', 'Ship-to Party')
                ->first();
        }

        if (!$shipToCustomer && $soldToCustomer) {
            $shipToCustomer = $this->resolveShipToForSoldTo($soldToCustomer);
        }

        if (!$shipToCustomer) {
            $shipToCustomer = $soldToCustomer;
        }

        $booking->sold_to = $booking->sold_to ?: (string) ($soldToCustomer?->bp_code ?? '');
        $booking->sold_to_name = $booking->sold_to_name ?: (string) ($soldToCustomer?->name ?? '');

        $booking->ship_to = $booking->ship_to ?: (string) ($shipToCustomer?->bp_code ?? $soldToCustomer?->bp_code ?? '');
        $booking->ship_to_name = $booking->ship_to_name ?: (string) ($shipToCustomer?->name ?? $soldToCustomer?->name ?? '');

        $booking->sold_to_address = (string) ($soldToCustomer?->address ?? '');
        $booking->ship_to_address = (string) ($shipToCustomer?->address ?? $soldToCustomer?->address ?? '');

        $booking->sold_to_region = trim(collect([
            $soldToCustomer?->city_municipality ?? null,
            $soldToCustomer?->region ?? null,
        ])->filter()->implode(', '));

        $booking->ship_to_region = trim(collect([
            $shipToCustomer?->city_municipality ?? $soldToCustomer?->city_municipality ?? null,
            $shipToCustomer?->region ?? $soldToCustomer?->region ?? null,
        ])->filter()->implode(', '));

        $booking->ship_to_relation = (
            (string) ($booking->ship_to ?? '') !== ''
            && (string) ($booking->ship_to ?? '') === (string) ($booking->sold_to ?? '')
        ) ? 'same' : 'linked';
    }

    private function generateDoNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = 'DO' . $date;

        $latest = Booking::query()
            ->where('do_number', 'like', $prefix . '%')
            ->orderByDesc('do_number')
            ->value('do_number');

        $next = 1;

        if ($latest) {
            $lastSequence = (int) substr($latest, strlen($prefix));
            $next = $lastSequence + 1;
        }

        if ($next > 99999) {
            throw new \Exception("DO number limit reached for today ({$date}).");
        }

        return $prefix . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function createPicklist(): void
    {
        abort_unless(Auth::user()->isDpc(), 403, 'Only DPC team can create picklists.');

        if (!$this->booking) {
            $this->addError('doNumber', 'No booking found. Search by Sales Order number first.');
            return;
        }

        $picklistNumber = null;

        DB::transaction(function () use (&$picklistNumber) {
            $newDo = $this->booking->do_number;

            if (empty($newDo)) {
                $newDo = $this->generateDoNumber();

                $this->booking->update([
                    'do_number' => $newDo,
                ]);
            }

            $this->booking->update(['do_number' => $newDo]);

            $picklist = Picklist::create([
                'picklist_number' => Picklist::generateNumber(),
                'booking_id'      => $this->booking->id,
                'do_number'       => $newDo,
                'created_by'      => Auth::id(),
                'status'          => Picklist::STATUS_DRAFT,
                'notes'           => $this->notes,
            ]);

            $picklistNumber = $picklist->picklist_number;

            foreach ($this->booking->items as $item) {
                PicklistItem::create([
                    'picklist_id'      => $picklist->id,
                    'booking_item_id'  => $item->id,
                    'item_number'      => $item->item_number,
                    'product_id'       => $item->product_id,
                    'quantity'         => $item->quantity,
                    'storage_location' => $item->storage_location,
                    'status'           => 'pending',
                ]);
            }

            $this->booking->update(['status' => Booking::STATUS_PICKLISTED]);

            AuditLog::picklist(
                picklistId:  $picklist->id,
                bookingId:   $this->booking->id,
                action:      'create_picklist',
                description: "Picklist {$picklist->picklist_number} created for booking {$this->booking->so_number} (DO: {$newDo}). " . $this->booking->items->count() . " item(s).",
                newValues:   [
                    'picklist_number' => $picklist->picklist_number,
                    'do_number'       => $newDo,
                    'so_number'       => $this->booking->so_number,
                    'item_count'      => $this->booking->items->count(),
                ]
            );

            AuditLog::booking(
                bookingId:   $this->booking->id,
                action:      'create_picklist',
                description: "Picklist {$picklist->picklist_number} created. Booking status changed to Picklisted.",
                newValues:   ['picklist_number' => $picklist->picklist_number, 'do_number' => $newDo]
            );

            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::withRoleSlug('sales_admin')->get(),
                new \App\Notifications\PicklistCreatedNotification($picklist)
            );

            $this->picklistId = $picklist->id;
        });

        $this->created   = true;
        $this->booking   = null;
        $this->doNumber  = '';
        $this->itemsPage = 1;

        session()->flash('success', "Picklist {$picklistNumber} created successfully.");
    }

    // ── AI Note Generator listener ─────────────────────────────────────────
    protected $listeners = ['ai-note-generated' => 'applyAiNote'];

    public function applyAiNote(string $text, string $field = 'notes'): void
    {
        if ($field === 'notes') {
            $this->notes = $text;
        }
    }

    public function render()
    {
        abort_unless(Auth::user()->isDpc(), 403);

        return view('livewire.picklist.create-picklist')
            ->layout('layouts.app', ['title' => 'Create Picklist']);
    }
}
