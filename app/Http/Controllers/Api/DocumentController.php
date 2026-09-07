<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\DeliveryDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DocumentController extends ApiController
{
    /* =====================================================================
       GET /api/documents
       Query: search, status, type, page, per_page
    ===================================================================== */
    public function index(Request $request): JsonResponse
    {
        $documents = DeliveryDocument::with(['booking', 'picklist', 'generator'])
            ->when($request->search, fn($q) =>
                $q->where('document_number', 'like', "%{$request->search}%")
                  ->orWhere('do_number',     'like', "%{$request->search}%")
                  ->orWhere('so_number','like', "%{$request->search}%"))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->type,   fn($q) => $q->where('type', $request->type))
            ->orderByDesc('created_at')
            ->paginate(min((int)($request->per_page ?? 20), 100));

        return $this->paginated($documents->through(fn($d) => $this->formatDocument($d)));
    }

    /* =====================================================================
       GET /api/documents/ready-bookings
       Bookings ready for document generation (picklisted but not completed)
    ===================================================================== */
    public function readyBookings(): JsonResponse
    {
        $bookings = Booking::with(['items', 'picklists'])
            ->whereIn('status', [Booking::STATUS_PICKLISTED, Booking::STATUS_IN_QUEUE])
            ->whereHas('picklists')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn($b) => [
                'id'             => $b->id,
                'so_number' => $b->so_number,
                'do_number'      => $b->do_number,
                'sold_to'        => $b->sold_to,
                'sold_to_name'   => $b->sold_to_name,
                'status'         => $b->status,
                'total_amount'   => $b->items->sum('total_amount'),
                'items_count'    => $b->items->count(),
            ]);

        return $this->success($bookings);
    }

    /* =====================================================================
       GET /api/documents/{id}
    ===================================================================== */
    public function show(int $id): JsonResponse
    {
        $document = DeliveryDocument::with(['booking.items', 'picklist', 'generator'])
            ->findOrFail($id);

        return $this->success($this->formatDocument($document, true));
    }

    /* =====================================================================
       POST /api/documents/generate/{bookingId}
       Generates deliverable + DR documents for a booking
    ===================================================================== */
    public function generate(int $bookingId): JsonResponse
    {
        $booking  = Booking::with(['items', 'picklists'])->findOrFail($bookingId);
        $picklist = $booking->picklists()->latest()->first();

        if (!in_array($booking->status, [Booking::STATUS_PICKLISTED, Booking::STATUS_IN_QUEUE])) {
            return $this->error('Booking must be picklisted before generating documents.', 422);
        }

        $generated = [];

        DB::transaction(function () use ($booking, $picklist, &$generated) {
            $deliverable = DeliveryDocument::create([
                'document_number' => DeliveryDocument::generateNumber(DeliveryDocument::TYPE_DELIVERABLE),
                'booking_id'      => $booking->id,
                'picklist_id'     => $picklist?->id,
                'type'            => DeliveryDocument::TYPE_DELIVERABLE,
                'do_number'       => $booking->do_number,
                'so_number'  => $booking->so_number,
                'sold_to'         => $booking->sold_to,
                'ship_to'         => $booking->ship_to,
                'total_amount'    => $booking->items->sum('total_amount'),
                'generated_by'    => Auth::id(),
                'status'          => DeliveryDocument::STATUS_GENERATED,
            ]);

            $dr = DeliveryDocument::create([
                'document_number' => DeliveryDocument::generateNumber(DeliveryDocument::TYPE_DR),
                'booking_id'      => $booking->id,
                'picklist_id'     => $picklist?->id,
                'type'            => DeliveryDocument::TYPE_DR,
                'do_number'       => $booking->do_number,
                'so_number'  => $booking->so_number,
                'sold_to'         => $booking->sold_to,
                'ship_to'         => $booking->ship_to,
                'total_amount'    => $booking->items->sum('total_amount'),
                'generated_by'    => Auth::id(),
                'status'          => DeliveryDocument::STATUS_GENERATED,
            ]);

            $booking->update(['status' => Booking::STATUS_COMPLETED]);
            if ($picklist) {
                $picklist->update(['status' => 'completed']);
            }

            $generated = [
                'deliverable' => $this->formatDocument($deliverable),
                'dr_document' => $this->formatDocument($dr),
            ];
        });

        return $this->success($generated, "Documents generated for DR# {$booking->so_number}.", 201);
    }

    /* =====================================================================
       PATCH /api/documents/{id}/print
    ===================================================================== */
    public function markPrinted(int $id): JsonResponse
    {
        $doc = DeliveryDocument::findOrFail($id);
        $doc->update(['status' => DeliveryDocument::STATUS_PRINTED, 'printed_at' => now()]);

        return $this->success(['status' => $doc->status], 'Document marked as printed.');
    }

    /* =====================================================================
       PATCH /api/documents/{id}/export
    ===================================================================== */
    public function markExported(int $id): JsonResponse
    {
        $doc = DeliveryDocument::findOrFail($id);
        $doc->update(['status' => DeliveryDocument::STATUS_EXPORTED, 'exported_at' => now()]);

        // If both docs for this booking are exported → mark booking completed
        $booking = $doc->booking;
        $allDone = $booking->documents()
            ->whereIn('status', [DeliveryDocument::STATUS_EXPORTED, DeliveryDocument::STATUS_COMPLETED])
            ->count();
        if ($allDone >= 2) {
            $booking->update(['status' => Booking::STATUS_COMPLETED]);
        }

        return $this->success(['status' => $doc->status], 'Document marked as exported.');
    }

    /* =====================================================================
       GET /api/documents/{id}/print-data
    ===================================================================== */
    public function printData(int $id): JsonResponse
    {
        $document = DeliveryDocument::with(['booking.items', 'picklist', 'generator'])
            ->findOrFail($id);

        return $this->success($this->formatDocument($document, true));
    }

    /* =====================================================================
       Private helper
    ===================================================================== */
    private function formatDocument(DeliveryDocument $d, bool $detailed = false): array
    {
        $data = [
            'id'              => $d->id,
            'document_number' => $d->document_number,
            'type'            => $d->type,
            'do_number'       => $d->do_number,
            'so_number'  => $d->so_number,
            'sold_to'         => $d->sold_to,
            'ship_to'         => $d->ship_to,
            'total_amount'    => $d->total_amount,
            'status'          => $d->status,
            'printed_at'      => $d->printed_at?->toIso8601String(),
            'exported_at'     => $d->exported_at?->toIso8601String(),
            'created_at'      => $d->created_at?->toIso8601String(),
            'generated_by'    => $d->generator ? ['id' => $d->generator->id, 'name' => $d->generator->name] : null,
        ];

        if ($detailed) {
            $data['booking']  = $d->booking  ? ['id' => $d->booking->id,  'so_number' => $d->booking->so_number, 'items' => $d->booking->items] : null;
            $data['picklist'] = $d->picklist ? ['id' => $d->picklist->id, 'picklist_number' => $d->picklist->picklist_number] : null;
        }

        return $data;
    }
}
