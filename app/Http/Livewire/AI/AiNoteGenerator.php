<?php

namespace App\Http\Livewire\AI;

use App\Services\AIService;
use App\Models\Booking;
use App\Models\Picklist;
use Livewire\Component;
use Livewire\WithFileUploads;

class AiNoteGenerator extends Component
{
    use WithFileUploads;

    public string $type = 'booking';
    public ?int $entityId = null;
    public string $targetField = 'notes';

    public bool $open = false;
    public bool $loading = false;
    public string $input = '';
    public array $messages = [];
    public string $error = '';

    // Optional photo attachment (e.g. goods photo, scanned document) that
    // gets factored into the generated note when present.
    public $photo = null;
    public bool $visionAvailable = false;

    public function mount(string $type = 'booking', ?int $entityId = null, string $targetField = 'notes'): void
    {
        $this->type = $type;
        $this->entityId = $entityId;
        $this->targetField = $targetField;
        $this->visionAvailable = AIService::supportsVision();
    }

    public function removePhoto(): void
    {
        $this->photo = null;
    }

    public function toggleOpen(): void
    {
        $this->open = ! $this->open;
        $this->error = '';
    }

    public function clearChat(): void
    {
        $this->messages = [];
        $this->input = '';
        $this->error = '';
    }

    public function quickPrompt(string $text): void
    {
        $this->input = $text;
        $this->sendMessage();
    }

    public function sendMessage(): void
    {
        $prompt = trim($this->input);

        if ($prompt === '' || $this->loading) {
            return;
        }

        $this->loading = true;
        $this->error = '';
        $label = $prompt . ($this->photo ? ' 📷 (with photo attached)' : '');
        $this->messages[] = ['role' => 'user', 'content' => $label];
        $this->input = '';

        try {
            $context = $this->buildContext();
            $reply = $this->photo
                ? $this->generateWithPhoto($context, $prompt)
                : AIService::generateNote($context . "\n\nUser question: " . $prompt);

            $this->messages[] = [
                'role' => 'assistant',
                'content' => trim($reply ?: 'Sorry, I could not generate a response right now.'),
            ];

            $this->dispatchBrowserEvent('ai-scroll-bottom');
        } catch (\Throwable $e) {
            $this->error = 'AI error: ' . $e->getMessage();
        }

        $this->loading = false;
    }

    /**
     * Generate a note that also takes the attached photo into account.
     * Falls back to text-only generation if vision isn't configured.
     */
    protected function generateWithPhoto(string $context, string $userInstruction = ''): ?string
    {
        if (! AIService::supportsVision()) {
            $this->error = 'The active AI model does not support image analysis — generating a text-only note instead. Set AI_MODEL to a vision-capable model to enable photo-aware notes.';
            return AIService::generateNote($context . ($userInstruction ? "\n\nUser question: {$userInstruction}" : ''));
        }

        $mime   = $this->photo->getMimeType() ?: 'image/jpeg';
        $base64 = base64_encode(file_get_contents($this->photo->getRealPath()));

        return AIService::generateNoteFromImage($context, $base64, $mime, $userInstruction);
    }

    public function generate(): void
    {
        $this->input = 'Generate a professional note for this record.';
        $this->sendMessage();
    }

    public function useLatestNote(): void
    {
        $last = collect($this->messages)->where('role', 'assistant')->last();

        if ($last && ! empty($last['content'])) {
            $this->emitUp('ai-note-generated', $last['content'], $this->targetField);
        }
    }

    protected function buildContext(): string
    {
        if ($this->type === 'picklist' && $this->entityId) {
            $pl = Picklist::with('booking.items')->find($this->entityId);
            if ($pl) {
                $itemCount = $pl->booking?->items->count() ?? 0;
                $total = $pl->booking?->items->sum('total_amount') ?? 0;

                return "You are STAR AI for Co Ban Kiat Hardware. Answer only about this picklist/booking context.\n" .
                    "Picklist Number: {$pl->picklist_number}\n" .
                    "DO Number: {$pl->do_number}\n" .
                    "SO Number: {$pl->booking?->so_number}\n" .
                    "Items: {$itemCount}\n" .
                    "Total Amount: PHP " . number_format($total, 2) . "\n" .
                    "Status: {$pl->status}\n" .
                    "Pillar: {$pl->booking?->pillar}";
            }
        }

        if ($this->type === 'booking' && $this->entityId) {
            $b = Booking::with('items')->find($this->entityId);
            if ($b) {
                $itemCount = $b->items->count();
                $total = $b->items->sum('total_amount');

                return "You are STAR AI for Co Ban Kiat Hardware. Answer only about this sales booking context.\n" .
                    "SO Number: {$b->so_number}\n" .
                    "DO Number: {$b->do_number}\n" .
                    "Customer Reference: {$b->customer_reference}\n" .
                    "Pillar: {$b->pillar}\n" .
                    "Order Type: {$b->order_type}\n" .
                    "Items: {$itemCount}\n" .
                    "Total Amount: PHP " . number_format($total, 2) . "\n" .
                    "Status: {$b->status}";
            }
        }

        return 'You are STAR AI, a logistics and sales assistant for Co Ban Kiat Hardware. Help with bookings, picklists, DO, DR, and workflow questions.';
    }

    public function render()
    {
        return view('livewire.ai.ai-note-generator');
    }
}
