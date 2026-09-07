<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Pillar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends ApiController
{
    /* =====================================================================
       GET /api/bookings
       Query: search, status, pillar, page, per_page
    ===================================================================== */
    public function index(Request $request): JsonResponse
    {
        $user  = Auth::user();
        $query = Booking::with(['items.product', 'creator', 'picklists', 'customer', 'shipToCustomer', 'pillarRef'])
            ->when($request->search, fn($q) =>
                $q->where('so_number', 'like', "%{$request->search}%")
                  ->orWhere('do_number',    'like', "%{$request->search}%")
                  ->orWhereHas('customer', fn($cq) => $cq->where('bp_code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%"))
                  ->orWhereHas('shipToCustomer', fn($cq) => $cq->where('bp_code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->pillar, function ($q) use ($request) {
                $pillarId = Pillar::where('pillar_key', $request->pillar)
                    ->orWhere('pillar_number', (string) $request->pillar)
                    ->value('id');
                if ($pillarId) $q->where('pillar_id', $pillarId);
            })
            ->orderByDesc('created_at');

        // Warehouse users only see booked/in_queue
        if ($user->isWarehouse() && !$user->isAdmin()) {
            $query->whereIn('status', [Booking::STATUS_BOOKED, Booking::STATUS_IN_QUEUE]);
        }

        $perPage  = min((int)($request->per_page ?? 20), 100);
        $bookings = $query->paginate($perPage);

        return $this->paginated($bookings->through(fn($b) => $this->formatBooking($b)));
    }

    /* =====================================================================
       GET /api/bookings/{id}
    ===================================================================== */
    public function show(int $id): JsonResponse
    {
        $booking = Booking::with(['items.product', 'creator', 'picklists', 'customer', 'shipToCustomer', 'pillarRef', 'documents'])
            ->findOrFail($id);

        return $this->success($this->formatBooking($booking, true));
    }

    /* =====================================================================
       POST /api/bookings/sales-document
       Creates a new booking (sales document) manually
    ===================================================================== */
    public function createSalesDocument(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isSalesAdmin(), 403, 'Unauthorized.');

        $data = $request->validate([
            'order_type'              => 'required|in:XFRO,VA01,ZCON',
            'sales_organization'      => 'required|string|max:10',
            'pillar'                  => 'required|in:10,20,70',
            'division'                => 'nullable|string|max:10',
            'sales_office'            => 'nullable|string|max:10',
            'sales_group'             => 'nullable|string|max:10',
            'sold_to'                 => 'nullable|string|max:50',
            'sold_to_name'            => 'nullable|string|max:255',
            'ship_to'                 => 'nullable|string|max:50',
            'ship_to_name'            => 'nullable|string|max:255',
            'customer_id'             => 'nullable|exists:tbl_customers,id',
            'customer_reference'      => 'nullable|string|max:100',
            'customer_reference_date' => 'nullable|date',
            'storage_location'        => 'required|string|max:20',
            'notes'                   => 'nullable|string|max:1000',
            'manual_so_number'        => 'required|string|max:50|unique:tbl_bookings,so_number',
            'manual_do_number'        => 'nullable|string|max:50|unique:tbl_bookings,do_number',
            'items'                   => 'required|array|min:1',
            'items.*.product_id'      => 'nullable|exists:tbl_products,id',
            'items.*.material_code'   => 'nullable|string|max:50|exists:tbl_products,material_code',
            'items.*.quantity'        => 'required|numeric|min:0.001',
            'items.*.unit_price'      => 'required|numeric|min:0',
                        'items.*.zds1'            => 'nullable|numeric|min:0|max:100',
            'items.*.zds2'            => 'nullable|numeric|min:0|max:100',
            'items.*.zds3'            => 'nullable|numeric|min:0|max:100',
            'items.*.storage_location'=> 'nullable|string|max:20',
        ]);

        $booking = null;

        DB::transaction(function () use ($data, &$booking) {
            $pillar = Pillar::where('pillar_number', (string) $data['pillar'])->firstOrFail();
            $soldToCustomer = !empty($data['customer_id'])
                ? Customer::findOrFail($data['customer_id'])
                : Customer::where('bp_code', $data['sold_to'] ?? '')->firstOrFail();
            $shipToCustomer = !empty($data['ship_to'])
                ? Customer::where('bp_code', $data['ship_to'])->first()
                : $soldToCustomer;
            $booking = Booking::create([
                'so_number'          => $data['manual_so_number'],
                'do_number'               => $data['manual_do_number'] ?? null,
                'sales_organization'      => $data['sales_organization'],
                'pillar_id'               => $pillar->id,
                'order_type'              => $data['order_type'],
                'transaction_code'        => $data['order_type'],
                'division'                => $data['division'] ?? null,
                'sales_office'            => $data['sales_office'] ?? null,
                'sales_group'             => $data['sales_group'] ?? null,
                'customer_id'             => $soldToCustomer->id,
                'ship_to_customer_id'     => $shipToCustomer?->id,
                'customer_reference'      => $data['customer_reference'] ?? null,
                'customer_reference_date' => $data['customer_reference_date'] ?? null,
                'storage_location'        => $data['storage_location'],
                'status'                  => Booking::STATUS_PENDING,
                'notes'                   => $data['notes'] ?? null,
                'created_by'              => Auth::id(),
            ]);

            foreach ($data['items'] as $idx => $item) {
                $qty       = (float)$item['quantity'];
                $unitPrice = (float)$item['unit_price'];
                $zds1      = (float)($item['zds1'] ?? 0);
                $zds2      = (float)($item['zds2'] ?? 0);
                $zds3      = (float)($item['zds3'] ?? 0);

                $product = !empty($item['product_id']) ? Product::find($item['product_id']) : Product::where('material_code', $item['material_code'] ?? '')->first();

                $subtotal  = $unitPrice * $qty;
                $afterZds1 = $subtotal * (1 - $zds1 / 100);
                $afterZds2 = $afterZds1 * (1 - $zds2 / 100);
                $net       = $afterZds2 * (1 - $zds3 / 100);

                BookingItem::create([
                    'booking_id'           => $booking->id,
                    'item_number'          => str_pad(($idx + 1) * 10, 6, '0', STR_PAD_LEFT),
                    'product_id'           => $product?->id,
                    'quantity'             => $qty,
                    'unit_price'           => $unitPrice,
                    'discount_zds1'        => $zds1,
                    'discount_zds2'        => $zds2,
                    'discount_zds3'        => $zds3,
                    'net_price'            => round($net / $qty, 2),
                    'tax_amount'           => 0,
                    'total_amount'         => round($net, 2),
                    'storage_location'     => $item['storage_location'] ?? $data['storage_location'],
                ]);
            }
        });

        $booking->load(['items.product', 'creator']);

        return $this->success($this->formatBooking($booking, true), 'Sales document created.', 201);
    }

    /* =====================================================================
       POST /api/bookings/confirm
       Confirms (books) selected pending bookings
       Body: { "ids": [1, 2, 3] }
    ===================================================================== */
    public function confirm(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isSalesAdmin(), 403, 'Unauthorized.');

        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:tbl_bookings,id',
        ]);

        $bookings = Booking::whereIn('id', $data['ids'])
            ->where('status', Booking::STATUS_PENDING)
            ->get();

        if ($bookings->isEmpty()) {
            return $this->error('No pending bookings found with the given IDs.', 422);
        }

        $count = 0;
        foreach ($bookings as $booking) {
            $booking->update([
                'status'    => Booking::STATUS_BOOKED,
                'booked_at' => now(),
            ]);
            $count++;
        }

        return $this->success(['booked_count' => $count], "{$count} booking(s) confirmed and added to Warehouse queue.");
    }

    /* =====================================================================
       DELETE /api/bookings/{id}
       Cancels (permanently deletes) a booking
    ===================================================================== */
    public function cancel(int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);

        if (!in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_BOOKED])) {
            return $this->error('Only pending or booked bookings can be cancelled.', 422);
        }

        DB::transaction(function () use ($booking) {
            $booking->update(['status' => Booking::STATUS_CANCELLED]);
        });

        return $this->success(null, "Booking #{$booking->so_number} cancelled.");
    }

    /* =====================================================================
       POST /api/bookings/manual-entry
       Quick manual SO entry
    ===================================================================== */
    public function manualEntry(Request $request): JsonResponse
    {
        $data = $request->validate([
            'so_number' => 'required|string|max:50|unique:tbl_bookings,do_number',
            'pillar'    => 'required|in:gentrade_20,new_market_70,new_market_10,10,20,70',
            'sold_to'   => 'nullable|string|max:100',
            'notes'     => 'nullable|string|max:500',
        ]);

        $booking = Booking::create([
            'so_number'     => 'DR-' . now()->format('Ymd') . '-' . str_pad(Booking::count() + 1, 6, '0', STR_PAD_LEFT),
            'do_number'          => $data['so_number'],
            'sales_organization' => '1XXX',
            'pillar_id'          => Pillar::where('pillar_key', $data['pillar'])->orWhere('pillar_number', (string) $data['pillar'])->value('id'),
            'customer_id'        => Customer::where('bp_code', $data['sold_to'] ?? '')->value('id'),
            'storage_location'   => '1001',
            'status'             => Booking::STATUS_PENDING,
            'notes'              => $data['notes'] ?? null,
            'created_by'         => Auth::id(),
        ]);

        return $this->success($this->formatBooking($booking), 'Manual entry saved.', 201);
    }

    /* =====================================================================
       GET /api/bookings/{id}/items
    ===================================================================== */
    public function items(int $id): JsonResponse
    {
        $booking = Booking::with('items')->findOrFail($id);
        return $this->success($booking->items);
    }

    /* =====================================================================
       Private helper: format a Booking for JSON output
    ===================================================================== */
    private function formatBooking(Booking $b, bool $detailed = false): array
    {
        $data = [
            'id'                     => $b->id,
            'so_number'         => $b->so_number,
            'do_number'              => $b->do_number,
            'sales_organization'     => $b->sales_organization,
            'pillar'                 => $b->pillar,
            'order_type'             => $b->order_type,
            'sold_to'                => $b->sold_to,
            'sold_to_name'           => $b->sold_to_name,
            'ship_to'                => $b->ship_to,
            'storage_location'       => $b->storage_location,
            'status'                 => $b->status,
            'booked_at'              => $b->booked_at?->toIso8601String(),
            'created_at'             => $b->created_at?->toIso8601String(),
            'created_by'             => $b->creator ? ['id' => $b->creator->id, 'name' => $b->creator->name] : null,
            'items_count'            => $b->relationLoaded('items') ? $b->items->count() : null,
            'total_amount'           => $b->relationLoaded('items') ? $b->items->sum('total_amount') : null,
            'picklists_count'        => $b->relationLoaded('picklists') ? $b->picklists->count() : null,
        ];

        if ($detailed) {
            $data['customer_reference']      = $b->customer_reference;
            $data['customer_reference_date'] = $b->customer_reference_date?->toDateString();
            $data['notes']                   = $b->notes;
            $data['validation_status']       = $b->validation_status;
            $data['validation_errors']       = $b->validation_errors;
            $data['items'] = $b->relationLoaded('items') ? $b->items->map(fn($item) => [
                'id'                   => $item->id,
                'item_number'          => $item->item_number,
                'product_id'            => $item->product_id,
                'material_code'        => $item->product?->material_code,
                'material_description' => $item->product?->material_description,
                'quantity'             => $item->quantity,
                'unit_of_measure'      => $item->unit_of_measure,
                'unit_price'           => $item->unit_price,
                'discount_zds1'        => $item->discount_zds1,
                'discount_zds2'        => $item->discount_zds2,
                'discount_zds3'        => $item->discount_zds3,
                'net_price'            => $item->net_price,
                'total_amount'         => $item->total_amount,
                'storage_location'     => $item->storage_location,
            ])->toArray() : [];
        }

        return $data;
    }
}
