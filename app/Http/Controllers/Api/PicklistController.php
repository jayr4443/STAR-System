<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\Picklist;
use App\Models\PicklistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PicklistController extends ApiController
{
    /* =====================================================================
       GET /api/picklists
       Query: search, status, page, per_page
    ===================================================================== */
    public function index(Request $request): JsonResponse
    {
        $query = Picklist::with(['booking', 'items', 'creator'])
            ->when($request->search, fn($q) =>
                $q->where('picklist_number', 'like', "%{$request->search}%")
                  ->orWhere('do_number', 'like', "%{$request->search}%"))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at');

        $perPage   = min((int)($request->per_page ?? 20), 100);
        $picklists = $query->paginate($perPage);

        return $this->paginated($picklists->through(fn($p) => $this->formatPicklist($p)));
    }

    /* =====================================================================
       GET /api/picklists/{id}
    ===================================================================== */
    public function show($id)
    {
        // Method 1: Using LEFT JOIN to get booking items with prices
        $picklist = Picklist::with(['creator'])
            ->findOrFail($id);
        
        // Get picklist items with LEFT JOIN to booking_items
        $itemsWithPrices = DB::table('tbl_picklist_items as pi')
            ->leftJoin('tbl_booking_items as bi', 'pi.booking_item_id', '=', 'bi.id')
            ->leftJoin('tbl_products as p', 'p.id', '=', 'pi.product_id')
            ->where('pi.picklist_id', $id)
            ->select(
                'pi.*',
                'bi.unit_price',
                'bi.total_amount',
                'bi.discount',
                'bi.original_price',
                'p.unit_of_measure as booking_uom'
            )
            ->get();
        
        // Get booking information
        $booking = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_customers as c', 'b.customer_id', '=', 'c.id')
            ->where('b.id', $picklist->booking_id)
            ->select(
                'b.*',
                'c.name as customer_name',
                'c.address as customer_address'
            )
            ->first();
        
        return view('print.picklist', [
            'picklist' => $picklist,
            'itemsWithPrices' => $itemsWithPrices,
            'booking' => $booking
        ]);
    }
    /* =====================================================================
       GET /api/picklists/search-booking?q=SO-NUMBER
       Search for a booked booking to create picklist from
    ===================================================================== */
    public function searchBooking(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isDpc(), 403, 'Only DPC team can create picklists.');

        $request->validate(['q' => 'required|string|min:1']);
        $q = trim($request->q);

        $suggestions = Booking::where('status', Booking::STATUS_BOOKED)
            ->where(fn($query) =>
                $query->where('do_number',      'like', "%{$q}%")
                      ->orWhere('so_number', 'like', "%{$q}%")
                      ->orWhere('sold_to',        'like', "%{$q}%"))
            ->whereDoesntHave('picklists', fn($p) => $p->where('status', '!=', 'cancelled'))
            ->select('id', 'do_number', 'so_number', 'sold_to', 'pillar', 'sold_to_name')
            ->limit(8)
            ->get();

        return $this->success($suggestions);
    }

    /* =====================================================================
       POST /api/picklists
       Body: { "do_number": "...", "notes": "..." }
    ===================================================================== */
    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isDpc(), 403, 'Only DPC team can create picklists.');

        $data = $request->validate([
            'do_number' => 'required|string|min:1',
            'notes'     => 'nullable|string|max:500',
        ]);

        $q = trim($data['do_number']);

        $booking = Booking::with('items')
            ->where('status', Booking::STATUS_BOOKED)
            ->where(fn($query) =>
                $query->where('do_number', $q)
                      ->orWhere('so_number', $q))
            ->first();

        if (!$booking) {
            return $this->error('No booked booking found for the given SO/DR number.', 404);
        }

        // Check for existing picklist
        $existing = Picklist::where('booking_id', $booking->id)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existing) {
            return $this->error("Picklist {$existing->picklist_number} already exists for this Sales Order.", 409);
        }

        $picklist = null;

        DB::transaction(function () use ($booking, $data, &$picklist) {
            $picklist = Picklist::create([
                'picklist_number' => Picklist::generateNumber(),
                'booking_id'      => $booking->id,
                'do_number'       => $booking->do_number,
                'created_by'      => Auth::id(),
                'status'          => Picklist::STATUS_DRAFT,
                'notes'           => $data['notes'] ?? null,
            ]);

            foreach ($booking->items as $item) {
                PicklistItem::create([
                    'picklist_id'          => $picklist->id,
                    'booking_item_id'      => $item->id,
                    'item_number'          => $item->item_number,
                    'product_id'           => $item->product_id,
                    'quantity'             => $item->quantity,
                    'storage_location'     => $item->storage_location,
                    'status'               => 'pending',
                ]);
            }

            $booking->update(['status' => Booking::STATUS_PICKLISTED]);
        });

        $picklist->load(['items.product', 'creator', 'booking']);

        return $this->success($this->formatPicklist($picklist, true), 'Picklist created successfully.', 201);
    }

    /* =====================================================================
       PATCH /api/picklists/{id}/print
       Marks picklist as printed
    ===================================================================== */
    public function markPrinted(int $id): JsonResponse
    {
        $picklist = Picklist::findOrFail($id);
        $picklist->update([
            'status'     => Picklist::STATUS_PRINTED,
            'printed_at' => now(),
        ]);

        return $this->success(['status' => $picklist->status], 'Picklist marked as printed.');
    }

    /* =====================================================================
       GET /api/picklists/{id}/print-data
       Returns full data needed to render a print view
    ===================================================================== */
    public function printData(int $id): JsonResponse
    {
        $picklist = Picklist::with([
            'booking.items',
            'booking.customer',
            'items',
            'creator',
        ])->findOrFail($id);

        return $this->success($this->formatPicklist($picklist, true));
    }

    /* =====================================================================
       Private helper
    ===================================================================== */
    private function formatPicklist(Picklist $p, bool $detailed = false): array
    {
        $data = [
            'id'              => $p->id,
            'picklist_number' => $p->picklist_number,
            'do_number'       => $p->do_number,
            'status'          => $p->status,
            'printed_at'      => $p->printed_at?->toIso8601String(),
            'created_at'      => $p->created_at?->toIso8601String(),
            'created_by'      => $p->creator ? ['id' => $p->creator->id, 'name' => $p->creator->name] : null,
            'notes'           => $p->notes,
            'items_count'     => $p->relationLoaded('items') ? $p->items->count() : null,
        ];

        if ($p->relationLoaded('booking')) {
            $data['booking'] = [
                'id'             => $p->booking?->id,
                'so_number' => $p->booking?->so_number,
                'do_number'      => $p->booking?->do_number,
                'sold_to'        => $p->booking?->sold_to,
                'sold_to_name'   => $p->booking?->sold_to_name,
                'pillar'         => $p->booking?->pillar,
                'status'         => $p->booking?->status,
            ];
        }

        if ($detailed && $p->relationLoaded('items')) {
            $data['items'] = $p->items->map(fn($item) => [
                'id'                   => $item->id,
                'item_number'          => $item->item_number,
                'product_id'            => $item->product_id,
                'material_code'        => $item->product?->material_code,
                'material_description' => $item->product?->material_description ?? $item->bookingItem?->product?->material_description,
                'quantity'             => $item->quantity,
                'unit_of_measure'      => $item->unit_of_measure,
                'storage_location'     => $item->storage_location,
                'status'               => $item->status,
            ])->toArray();
        }

        return $data;
    }
}
