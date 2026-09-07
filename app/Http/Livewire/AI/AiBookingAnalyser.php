<?php

namespace App\Http\Livewire\AI;

use App\Models\Booking;
use App\Services\AIService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * AiBookingAnalyser — mounts inline in the BookingShow or BookingList view.
 * Accepts a booking ID, fetches data, calls AI to check for anomalies,
 * and renders a compact risk badge + detail panel.
 *
 * Also supports an optional photo upload (scanned DR/SO, or a photo of
 * damaged/mismatched goods) which a vision-capable model will inspect
 * alongside the booking data.
 */
class AiBookingAnalyser extends Component
{
    use WithFileUploads;

    public int    $bookingId;
    public bool   $analysing  = false;
    public bool   $done       = false;
    public string $risk       = '';     // low | medium | high
    public array  $flags      = [];
    public string $suggestion = '';
    public string $error      = '';
    public bool   $expanded   = false;

    // ── Image inspection ────────────────────────────────────────────────
    public $photo = null;               // Livewire TemporaryUploadedFile
    public bool   $visionAvailable   = false;
    public bool   $inspectingPhoto   = false;
    public string $photoFinding      = '';
    public string $photoError        = '';

    public function mount(int $bookingId): void
    {
        $this->bookingId       = $bookingId;
        $this->visionAvailable = AIService::supportsVision();
    }

    public function updatedPhoto(): void
    {
        $this->photoFinding = '';
        $this->photoError   = '';
    }

    public function removePhoto(): void
    {
        $this->photo        = null;
        $this->photoFinding = '';
        $this->photoError   = '';
    }

    /**
     * Send the uploaded photo + current booking context to the AI vision model.
     */
    public function inspectPhoto(): void
    {
        if (! $this->photo || $this->inspectingPhoto) return;

        if (! AIService::supportsVision()) {
            $this->photoError = 'The active AI model does not support image analysis. Switch AI_MODEL to a vision-capable model (e.g. a Groq Llama-4 vision model, GPT-4o, or Gemini).';
            return;
        }

        $this->inspectingPhoto = true;
        $this->photoError      = '';
        $this->photoFinding    = '';

        try {
            $this->validate([
                'photo' => 'image|max:8192', // 8MB
            ]);

            $booking = Booking::with('items')->find($this->bookingId);
            $recordContext = $booking
                ? "SO Number: {$booking->so_number}\nDO Number: {$booking->do_number}\nCustomer: {$booking->sold_to}\nStatus: {$booking->status}\nPillar: {$booking->pillar}\nLine items: {$booking->items->count()}\nTotal: PHP " . number_format($booking->items->sum('total_amount'), 2)
                : '';

            $mime   = $this->photo->getMimeType() ?: 'image/jpeg';
            $base64 = base64_encode(file_get_contents($this->photo->getRealPath()));

            $finding = AIService::analyseImage($base64, $mime, $recordContext);

            $this->photoFinding = $finding ?: '';
            if (! $finding) {
                $this->photoError = 'Could not analyse the image right now. Please try again.';
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->photoError = collect($e->errors())->flatten()->first() ?? 'Invalid image.';
        } catch (\Throwable $e) {
            $this->photoError = 'Image analysis failed: ' . $e->getMessage();
        }

        $this->inspectingPhoto = false;
    }

    public function analyse(): void
    {
        if ($this->analysing) return;

        $this->analysing  = true;
        $this->done       = false;
        $this->error      = '';
        $this->flags      = [];
        $this->risk       = '';
        $this->suggestion = '';

        try {
            $booking = Booking::with('items')->find($this->bookingId);
            if (! $booking) {
                $this->error    = 'Booking not found.';
                $this->analysing = false;
                return;
            }

            // Check for duplicate SO/DO
            $dupSo = DB::table('tbl_bookings')
                ->where('so_number', $booking->so_number)
                ->where('id', '!=', $booking->id)
                ->whereNull('deleted_at')
                ->count();

            $dupDo = $booking->do_number ? DB::table('tbl_bookings')
                ->where('do_number', $booking->do_number)
                ->where('id', '!=', $booking->id)
                ->whereNull('deleted_at')
                ->count() : 0;

            $data = [
                'so_number'           => $booking->so_number,
                'do_number'           => $booking->do_number,
                'status'              => $booking->status,
                'pillar'              => $booking->pillar,
                'order_type'          => $booking->order_type,
                'items_count'         => $booking->items->count(),
                'total_qty'           => $booking->items->sum('quantity'),
                'total_amount'        => $booking->items->sum('total_amount'),
                'created_at'          => $booking->created_at?->toDateString(),
                'duplicate_so_count'  => $dupSo,
                'duplicate_do_count'  => $dupDo,
                'items'               => $booking->items->map(fn($i) => [
                    'material'    => $i->product?->material_code,
                    'description' => $i->material_description,
                    'quantity'    => $i->quantity,
                    'unit_price'  => $i->unit_price,
                    'net_price'   => $i->net_price,
                    'total'       => $i->total_amount,
                ])->toArray(),
            ];

            $result = AIService::analyseBooking($data);

            if ($result) {
                $this->risk       = $result['risk']       ?? 'low';
                $this->flags      = $result['flags']      ?? [];
                $this->suggestion = $result['suggestion'] ?? '';
                $this->done       = true;
            } else {
                $this->error = 'AI analysis unavailable. Check AI_API_KEY or HUGGINGFACE_API_KEY.';
            }
        } catch (\Throwable $e) {
            $this->error = 'Analysis failed: ' . $e->getMessage();
        }

        $this->analysing = false;
    }

    public function toggleExpanded(): void
    {
        $this->expanded = ! $this->expanded;
    }

    public function render()
    {
        return view('livewire.ai.ai-booking-analyser');
    }
}
