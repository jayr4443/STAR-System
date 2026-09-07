<?php

namespace App\Http\Livewire\AI;

use App\Services\AIService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Carbon\Carbon;

class AiAssistant extends Component
{
    public bool   $open    = false;
    public bool   $loading = false;
    public string $input   = '';
    public string $error   = '';

    // Messages live in localStorage on the client.
    // PHP only holds them for the duration of a request (for AI context).
    public array $messages = [];

    // Called by Alpine after restoring localStorage → syncs PHP context
    public function restoreMessages(array $messages): void
    {
        $this->messages = $messages;
    }

    public function toggleOpen(): void
    {
        $this->open  = !$this->open;
        $this->error = '';
    }

    public function clearChat(): void
    {
        $this->messages = [];
        $this->error    = '';
        $this->dispatchBrowserEvent('ai-clear-storage');
    }

    public function quickPrompt(string $prompt): void
    {
        $this->input = $prompt;
        $this->sendMessage();
    }

    public function sendMessage(?string $textFromClient = null, ?array $contextMessages = null): void
    {
        if ($textFromClient !== null) {
            $this->input = $textFromClient;
        }

        if ($contextMessages !== null) {
            $this->messages = array_slice($contextMessages, -12);
        }

        $text = trim($this->input);
        if (!$text || $this->loading) return;

        $this->error   = '';
        $this->loading = true;
        $this->input   = '';

        $ts = now()->format('h:i A');

        // Add user message (server-side copy for context)
        $this->messages[] = ['role' => 'user', 'content' => $text, 'ts' => $ts];

        // Try smart handler first
        $smart = $this->handleSmartRequest($text);
        if ($smart !== null) {
            $smart['ts'] = $ts;
            $this->messages[] = $smart;
            $this->loading = false;
            $this->dispatchBrowserEvent('ai-scroll-bottom');
            $this->dispatchBrowserEvent('ai-save-messages', ['messages' => $this->messages]);
            return;
        }

        try {
            $apiMessages = collect($this->messages)
                ->filter(fn($m) => in_array($m['role'] ?? null, ['user', 'assistant'], true))
                ->map(fn($m) => ['role' => $m['role'], 'content' => $m['content']])
                ->values()->take(-12)->toArray();

            $reply = AIService::assistantChat($apiMessages, $this->buildContext());

            if ($reply) {
                $msg        = $this->postProcessReply($reply);
                $msg['ts']  = $ts;
                // Add contextual follow-up suggestions based on reply content
                $msg['suggestions'] = $this->buildSuggestions($reply, $text);
                $this->messages[] = $msg;
            } else {
                $this->error = 'STAR AI is unavailable. Check AI_API_KEY in your .env file.';
                array_pop($this->messages);
            }
        } catch (\Throwable $e) {
            Log::error('AiAssistant error: ' . $e->getMessage());
            $this->error = 'Something went wrong. Please try again.';
            array_pop($this->messages);
        }

        $this->loading = false;
        $this->dispatchBrowserEvent('ai-scroll-bottom');
        $this->dispatchBrowserEvent('ai-save-messages', ['messages' => $this->messages]);
    }

    // ── Contextual follow-up suggestions ──────────────────────────────────

    private function buildSuggestions(string $reply, string $userInput): array
    {
        $lower = strtolower($reply . ' ' . $userInput);
        $suggestions = [];

        if (str_contains($lower, 'booking') || str_contains($lower, 'so-')) {
            $suggestions[] = 'Show me revenue insights for this month';
            $suggestions[] = 'How many open picklists are there today?';
        } elseif (str_contains($lower, 'picklist')) {
            $suggestions[] = 'Generate booking Excel report for this month';
            $suggestions[] = 'Show me revenue insights for this month';
        } elseif (str_contains($lower, 'revenue') || str_contains($lower, 'insight')) {
            $suggestions[] = 'Generate a booking summary report';
            $suggestions[] = 'How many open picklists are there today?';
        } elseif (str_contains($lower, 'product') || str_contains($lower, 'price')) {
            $suggestions[] = 'Show master data maintenance overview';
            $suggestions[] = 'What prices are expiring soon?';
        } elseif (str_contains($lower, 'customer')) {
            $suggestions[] = 'Show master data maintenance overview';
            $suggestions[] = 'List pillars and their customer counts';
        } elseif (str_contains($lower, 'discount')) {
            $suggestions[] = 'What discounts are expiring soon?';
            $suggestions[] = 'Show master data maintenance overview';
        }

        return array_slice($suggestions, 0, 2);
    }

    // ── Smart local handlers ───────────────────────────────────────────────

    private function handleSmartRequest(string $text): ?array
    {
        $lower = strtolower($text);

        // Look at the last few messages so follow-ups like "make it default" still work.
        $recentContext = strtolower(collect($this->messages)
            ->take(-6)
            ->pluck('content')
            ->implode(' '));

        $wantsExcel = str_contains($lower, 'excel')
            || str_contains($lower, 'xlsx')
            || str_contains($lower, 'spreadsheet')
            || str_contains($lower, 'export')
            || str_contains($lower, 'download')
            || str_contains($lower, 'report');

        $isBookingRelated = str_contains($lower, 'booking')
            || str_contains($lower, 'bookings')
            || str_contains($recentContext, 'booking excel')
            || str_contains($recentContext, 'booking report')
            || str_contains($recentContext, 'excel report of bookings');

        $isDefaultConfirmation = str_contains($lower, 'default')
            || str_contains($lower, 'proceed')
            || str_contains($lower, 'yes')
            || str_contains($lower, 'ok')
            || str_contains($lower, 'go ahead');

        // Must come before generic AI reply. This is what creates the Download Excel button.
        if (($wantsExcel && $isBookingRelated) || ($isDefaultConfirmation && str_contains($recentContext, 'excel'))) {
            return $this->handleBookingExcelReport($text);
        }

        if (preg_match('/print\s+so[-\s]?([\w\-]+)/i', $text, $m))
            return $this->handlePrintSO($m[1]);

        if (preg_match('/print\s+sales\s+order\s+([\w\-]+)/i', $text, $m))
            return $this->handlePrintSO($m[1]);

        if (preg_match('/print\s+dr[-\s]?([\w\-]+)/i', $text, $m))
            return $this->handlePrintDR($m[1]);

        if (preg_match('/print\s+(delivery\s+receipt|document)\s+([\w\-]+)/i', $text, $m))
            return $this->handlePrintDR($m[2]);

        if (preg_match('/(?:find|open|show|view|search)\s+(?:booking\s+)?(SO-[\w\-]+)/i', $text, $m))
            return $this->handleFindBooking($m[1]);

        if (str_contains($lower, 'booking summary') || str_contains($lower, 'summary report') || str_contains($lower, 'generate summary'))
            return $this->handleBookingSummary();

        // ── Dashboard / Sales Analytics ─────────────────────────────
        // Handles: "how much year earned", "on this year", "sales analytics", "dashboard revenue".
        if ($this->mentionsDashboardMetric($lower, $recentContext)) {
            return $this->handleDashboardSalesAnalytics($text, $recentContext);
        }

        if (str_contains($lower, 'revenue') || str_contains($lower, 'sales insights') || (str_contains($lower, 'insights') && str_contains($lower, 'month')))
            return $this->handleRevenueInsights();

        if ((str_contains($lower, 'open') || str_contains($lower, 'pending')) && str_contains($lower, 'picklist'))
            return $this->handleOpenPicklists();

        // ── Master data: Pillars / business lines ─────────────────────
        // Handles: "how many pillars do I have", "list pillars", "what are the pillars"
        if ($this->mentionsPillar($lower) && (
            str_contains($lower, 'how many') || str_contains($lower, 'count') ||
            str_contains($lower, 'list') || str_contains($lower, 'show') ||
            str_contains($lower, 'what') || str_contains($lower, 'summary') ||
            str_contains($lower, 'breakdown') || str_contains($lower, 'and their')
        )) {
            return $this->handlePillarOverview();
        }

        // ── Master data quick lists / maintenance navigation ─────────────
        // Handles: "show products", "maintenance list of prices", "list customers in GT-20", etc.
        if ($this->isListIntent($lower)) {
            if ($this->mentionsProductPrice($lower)) return $this->handleMaintenanceList('prices', $text);
            if ($this->mentionsProduct($lower))      return $this->handleMaintenanceList('products', $text);
            if ($this->mentionsCustomer($lower))     return $this->handleMaintenanceList('customers', $text);
            if ($this->mentionsDiscount($lower))     return $this->handleMaintenanceList('discounts', $text);
            if ($this->mentionsPillar($lower))       return $this->handlePillarOverview();
            if (str_contains($lower, 'maintenance') || str_contains($lower, 'master data')) {
                return $this->handleMaintenanceOverview();
            }
        }

        // ── Master data: Products ───────────────────────────────────────
        // "find product X", "search material MC-1023", "look up item ..."
        if (preg_match('/(?:find|search|look\s?up|show|view)\s+(?:product|material|item)s?\s+(.+)/i', $text, $m))
            return $this->handleFindProduct(trim($m[1]));

        // "price of X for GT-20", "how much is product X", "what is the price of ..."
        if (str_contains($lower, 'price') && !str_contains($lower, 'excel') && !str_contains($lower, 'report')) {
            if (preg_match('/price\s+(?:of|for)\s+(.+?)(?:\s+for\s+(gt-?20|nm-?10|nm-?70|gentrade|new\s?market|consign|nm\s?consign))?$/i', $text, $m)) {
                return $this->handleProductPrice(trim($m[1]), $m[2] ?? '');
            }
            if (preg_match('/how\s+much\s+(?:is|does)\s+(.+?)\s+cost/i', $text, $m)) {
                return $this->handleProductPrice(trim($m[1]), '');
            }
        }

        if (str_contains($lower, 'price') && (str_contains($lower, 'expir') || str_contains($lower, 'lapsing') || str_contains($lower, 'about to')))
            return $this->handleExpiringPrices();

        // ── Master data: Customers ──────────────────────────────────────
        if (preg_match('/(?:find|search|look\s?up|show|view)\s+customer\s+(.+)/i', $text, $m))
            return $this->handleFindCustomer(trim($m[1]));

        if (preg_match('/customers?\s+(?:in|under|for)\s+(gt-?20|nm-?10|nm-?70|gentrade|new\s?market|consign|nm\s?consign)/i', $text, $m))
            return $this->handleCustomersByPillar($m[1]);

        // ── Master data: Discounts ──────────────────────────────────────
        if (str_contains($lower, 'discount') && (str_contains($lower, 'expir') || str_contains($lower, 'lapsing') || str_contains($lower, 'about to')))
            return $this->handleExpiringDiscounts();

        if (preg_match('/discount\s+(?:for|on)\s+(.+?)(?:\s+for\s+(gt-?20|nm-?10|nm-?70|gentrade|new\s?market|consign|nm\s?consign))?$/i', $text, $m))
            return $this->handleDiscountLookup(trim($m[1]), $m[2] ?? '');

        // ── Master data: Pillars ────────────────────────────────────────
        if (str_contains($lower, 'pillar') && (str_contains($lower, 'list') || str_contains($lower, 'breakdown') || str_contains($lower, 'summary') || str_contains($lower, 'and their')))
            return $this->handlePillarOverview();

        // ── Master data: overall maintenance / data-health check ────────
        if (str_contains($lower, 'maintenance') || str_contains($lower, 'master data') || str_contains($lower, 'data health')
            || (str_contains($lower, 'overview') && (str_contains($lower, 'product') || str_contains($lower, 'customer') || str_contains($lower, 'pricing'))))
            return $this->handleMaintenanceOverview();

        return null;
    }

    private function handlePrintSO(string $soNumber): array
    {
        $raw        = trim($soNumber);
        $candidates = array_unique([$raw, strtoupper($raw), 'SO-' . preg_replace('/^SO[-\s]?/i', '', $raw)]);

        $booking = null;
        foreach ($candidates as $c) {
            $booking = DB::table('tbl_bookings')->where(fn($q) => $q->where('so_number', $c)->orWhere('so_number', 'like', "%{$c}%"))
                ->select('id', 'so_number', 'sold_to', 'status', 'pillar')->first();
            if ($booking) break;
        }

        if (!$booking) {
            return ['role' => 'assistant', 'content' => "I couldn't find SO **{$soNumber}**. Check the number or browse all bookings.", 'actions' => [
                ['label' => 'Browse All Bookings', 'icon' => '📋', 'view_url' => route('bookings.index')],
            ]];
        }

        $status = ucfirst(str_replace('_', ' ', $booking->status));
        $pillar = $booking->pillar === 'gentrade_20' ? 'GT-20' : 'NM-70';

        return ['role' => 'assistant', 'content' => "Found **{$booking->so_number}** — {$status} ({$pillar})\nCustomer: {$booking->sold_to}", 'actions' => [[
            'label'     => $booking->so_number,
            'meta'      => "{$status} · {$pillar}",
            'icon'      => '📄',
            'view_url'  => route('bookings.show', $booking->id),
            'print_url' => route('picklists.print.booking', $booking->id),
        ]]];
    }

    private function handlePrintDR(string $ref): array
    {
        $doc = DB::table('tbl_delivery_documents')->whereNull('deleted_at')
            ->where(fn($q) => $q->where('document_number', $ref)
                ->orWhere('document_number', 'like', "%{$ref}%")
                ->orWhere('so_number', 'like', "%{$ref}%"))
            ->select('id', 'document_number', 'so_number', 'sold_to', 'total_amount')->first();

        if (!$doc) {
            return ['role' => 'assistant', 'content' => "No DR found for **{$ref}**. It may not have been generated yet.", 'actions' => [
                ['label' => 'View All DRs', 'icon' => '📦', 'view_url' => route('documents.index')],
            ]];
        }

        $total = '₱' . number_format((float) $doc->total_amount, 2);
        return ['role' => 'assistant', 'content' => "Found DR **{$doc->document_number}**\nSO: {$doc->so_number} · Total: {$total}", 'actions' => [[
            'label'    => $doc->document_number,
            'meta'     => "SO: {$doc->so_number} · {$total}",
            'icon'     => '🧾',
            'view_url' => route('documents.index'),
            'dr_url'   => route('documents.print', $doc->id),
        ]]];
    }

    private function handleFindBooking(string $soNumber): array
    {
        $booking = DB::table('tbl_bookings')
            ->where('so_number', 'like', "%{$soNumber}%")
            ->select('id', 'so_number', 'sold_to', 'status', 'storage_location')->first();

        if (!$booking) {
            return ['role' => 'assistant', 'content' => "Couldn't find **{$soNumber}**. Try the bookings list.", 'actions' => [
                ['label' => 'Search Bookings', 'icon' => '🔍', 'view_url' => route('bookings.index')],
            ]];
        }

        $items  = DB::table('tbl_booking_items')->where('booking_id', $booking->id)->count();
        $status = ucfirst(str_replace('_', ' ', $booking->status));

        return ['role' => 'assistant', 'content' => "Found **{$booking->so_number}**\nCustomer: {$booking->sold_to}\nStatus: {$status} · {$items} line item(s)\nLocation: {$booking->storage_location}", 'actions' => [[
            'label'     => $booking->so_number,
            'meta'      => "{$status} · {$items} items",
            'icon'      => '📄',
            'view_url'  => route('bookings.show', $booking->id),
            'print_url' => route('picklists.print.booking', $booking->id),
        ]]];
    }

    private function handleOpenPicklists(): array
    {
        $counts  = DB::table('tbl_picklists')->whereIn('status', ['draft', 'printed'])
            ->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');
        $draft   = (int) $counts->get('draft', 0);
        $printed = (int) $counts->get('printed', 0);
        $total   = $draft + $printed;

        if ($total === 0) {
            return ['role' => 'assistant', 'content' => "✅ All clear — no open picklists right now!", 'actions' => [
                ['label' => 'View All Picklists', 'icon' => '📋', 'view_url' => route('picklists.index')],
            ], 'suggestions' => ['Generate a booking summary report', 'Show me revenue insights for this month']];
        }

        return ['role' => 'assistant', 'content' => "**{$total} open picklists** right now:\n• Draft: {$draft}\n• Printed / awaiting completion: {$printed}", 'actions' => [
            ['label' => "Open Picklists ({$total})", 'icon' => '📋', 'view_url' => route('picklists.index')],
        ], 'suggestions' => ['Generate a booking summary report', 'Show me revenue insights for this month']];
    }

    private function handleBookingExcelReport(string $text): array
    {
        $lower = strtolower($text);
        $from = Carbon::now()->startOfMonth()->toDateString();
        $to   = Carbon::now()->endOfMonth()->toDateString();

        if (preg_match('/today/i', $text)) {
            $from = Carbon::today()->toDateString();
            $to   = Carbon::today()->toDateString();
        } elseif (preg_match('/last month/i', $text)) {
            $from = Carbon::now()->subMonthNoOverflow()->startOfMonth()->toDateString();
            $to   = Carbon::now()->subMonthNoOverflow()->endOfMonth()->toDateString();
        }

        $status = '';
        foreach (['pending', 'booked', 'in_queue', 'completed', 'cancelled'] as $s) {
            if (str_contains($lower, str_replace('_', ' ', $s)) || str_contains($lower, $s)) {
                $status = $s;
                break;
            }
        }

        $pillar = '';
        if (str_contains($lower, 'gt-20') || str_contains($lower, 'gentrade') || str_contains($lower, 'gentrade_20')) {
            $pillar = 'gentrade_20';
        } elseif (str_contains($lower, 'nm-70') || str_contains($lower, 'new market') || str_contains($lower, 'new_market_70') || str_contains($lower, 'nm70')) {
            $pillar = 'new_market_70';
        }

        $params = array_filter([
            'from'   => $from,
            'to'     => $to,
            'status' => $status,
            'pillar' => $pillar,
        ], fn($v) => $v !== '');

        $query = DB::table('v_booking_list')
            ->when($from, fn($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('created_at', '<=', $to))
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($pillar, fn($q) => $q->where('pillar', $pillar));

        $count = (clone $query)->count();

        $preview = (clone $query)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['so_number', 'do_number', 'status', 'pillar', 'sold_to_name', 'items_count', 'created_at']);

        $previewText = $preview->isEmpty()
            ? 'No matching bookings found for the selected filters.'
            : $preview->map(fn($b) =>
                "• {$b->so_number} · " . ucfirst(str_replace('_', ' ', $b->status)) .
                " · {$b->sold_to_name} · {$b->items_count} item(s)"
            )->implode("\n");

        $downloadUrl = route('ai.reports.bookings.excel', $params);

        return [
            'role' => 'assistant',
            'content' =>
                "📊 **Booking Excel Report Ready**\n\n" .
                "I prepared an Excel export using these filters:\n" .
                "• Date: {$from} to {$to}\n" .
                "• Status: " . ($status ? ucfirst(str_replace('_', ' ', $status)) : 'All') . "\n" .
                "• Pillar: " . ($pillar ?: 'All') . "\n" .
                "• Matching bookings: {$count}\n\n" .
                "**Preview**\n{$previewText}",
            'actions' => [[
                'label' => 'Booking Excel Report',
                'meta' => "{$count} matching booking(s)",
                'icon' => '📊',
                'download_url' => $downloadUrl,
                'view_url' => route('bookings.index'),
            ]],
            'suggestions' => [
                'Generate booking Excel report today',
                'Generate completed booking Excel report this month',
            ],
        ];
    }

    private function handleBookingSummary(): array
    {
        $today     = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        $s = DB::table('tbl_bookings')->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status='pending'   THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status='booked'    THEN 1 ELSE 0 END) as booked,
                SUM(CASE WHEN status='in_queue'  THEN 1 ELSE 0 END) as in_queue,
                SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN DATE(created_at)=? THEN 1 ELSE 0 END) as today_count,
                SUM(CASE WHEN created_at>=?      THEN 1 ELSE 0 END) as month_count,
                SUM(CASE WHEN pillar='gentrade_20'   THEN 1 ELSE 0 END) as gt20,
                SUM(CASE WHEN pillar='new_market_70' THEN 1 ELSE 0 END) as nm70
            ", [$today->toDateString(), $thisMonth])->first();

        return [
            'role'    => 'assistant',
            'content' => "📊 **Booking Summary**\n\nToday: {$s->today_count} new · This month: {$s->month_count} total\n\nStatus breakdown:\n• Pending:   {$s->pending}\n• Booked:    {$s->booked}\n• In Queue:  {$s->in_queue}\n• Completed: {$s->completed}\n• Cancelled: {$s->cancelled}\n\nBy Pillar: GT-20 → {$s->gt20} | NM-70 → {$s->nm70}",
            'actions' => [
                ['label' => 'All Bookings',              'icon' => '📋', 'view_url' => route('bookings.index')],
                ['label' => "Pending ({$s->pending})",   'icon' => '⏳', 'view_url' => route('bookings.index') . '?status=pending'],
                ['label' => "Completed ({$s->completed})",'icon' => '✅','view_url' => route('bookings.index') . '?status=completed'],
            ],
            'suggestions' => ['Show me revenue insights for this month', 'How many open picklists are there today?'],
        ];
    }

    private function mentionsDashboardMetric(string $lower, string $recentContext = ''): bool
    {
        $ctx = $lower . ' ' . $recentContext;

        return str_contains($ctx, 'year earned')
            || str_contains($ctx, 'earned this year')
            || str_contains($ctx, 'this year earned')
            || str_contains($ctx, 'year revenue')
            || str_contains($ctx, 'annual revenue')
            || str_contains($ctx, 'sales analytics')
            || str_contains($ctx, 'dashboard')
            || (str_contains($ctx, 'how much') && (str_contains($ctx, 'earned') || str_contains($ctx, 'revenue') || str_contains($ctx, 'sales')))
            || (str_contains($lower, 'this year') && (str_contains($recentContext, 'earned') || str_contains($recentContext, 'revenue') || str_contains($recentContext, 'sales analytics')))
            || (str_contains($lower, 'on this year') && (str_contains($recentContext, 'earned') || str_contains($recentContext, 'revenue')));
    }

    private function handleDashboardSalesAnalytics(string $text = '', string $recentContext = ''): array
    {
        $lower = strtolower($text . ' ' . $recentContext);
        $now   = Carbon::now();

        if (preg_match('/\b(20\d{2})\b/', $text, $m)) {
            $year = (int) $m[1];
        } elseif (str_contains($lower, 'last year')) {
            $year = (int) $now->copy()->subYear()->format('Y');
        } else {
            $year = (int) $now->format('Y');
        }

        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd   = Carbon::create($year, 12, 31)->endOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd   = $now->copy()->endOfMonth();

        $baseCompleted = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
            ->where('b.status', 'completed');

        $yearStats = (clone $baseCompleted)
            ->whereBetween('b.updated_at', [$yearStart, $yearEnd])
            ->selectRaw('
                COUNT(DISTINCT b.id) as completed_transactions,
                COALESCE(SUM(COALESCE(bi.total_amount, COALESCE(bi.quantity,0) * COALESCE(bi.unit_price,0))), 0) as earned
            ')->first();

        $monthStats = (clone $baseCompleted)
            ->whereBetween('b.updated_at', [$monthStart, $monthEnd])
            ->selectRaw('
                COUNT(DISTINCT b.id) as completed_transactions,
                COALESCE(SUM(COALESCE(bi.total_amount, COALESCE(bi.quantity,0) * COALESCE(bi.unit_price,0))), 0) as earned
            ')->first();

        $monthly = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
            ->where('b.status', 'completed')
            ->whereBetween('b.updated_at', [$yearStart, $yearEnd])
            ->selectRaw('MONTH(b.updated_at) as month_no, COALESCE(SUM(COALESCE(bi.total_amount, COALESCE(bi.quantity,0) * COALESCE(bi.unit_price,0))), 0) as earned, COUNT(DISTINCT b.id) as transactions')
            ->groupByRaw('MONTH(b.updated_at)')
            ->orderByRaw('MONTH(b.updated_at)')
            ->get();

        $topMonth = $monthly->sortByDesc('earned')->first();
        $topMonthText = $topMonth
            ? Carbon::create($year, (int) $topMonth->month_no, 1)->format('F') . ' — ₱' . number_format((float) $topMonth->earned, 2)
            : 'No completed sales yet';

        $topCustomers = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
            ->leftJoin('tbl_customers as c', 'c.id', '=', 'b.customer_id')
            ->where('b.status', 'completed')
            ->whereBetween('b.updated_at', [$yearStart, $yearEnd])
            ->selectRaw('COALESCE(c.name, c.bp_code, "Unknown Customer") as customer_name, COALESCE(SUM(COALESCE(bi.total_amount, COALESCE(bi.quantity,0) * COALESCE(bi.unit_price,0))), 0) as earned')
            ->groupByRaw('COALESCE(c.name, c.bp_code, "Unknown Customer")')
            ->orderByDesc('earned')
            ->limit(3)
            ->get();

        $topCustomersText = $topCustomers->isEmpty()
            ? 'No completed customer sales yet.'
            : $topCustomers->map(fn($c) => '• ' . $c->customer_name . ' — ₱' . number_format((float) $c->earned, 2))->implode("\n");

        $yearEarned = (float) ($yearStats->earned ?? 0);
        $yearCompleted = (int) ($yearStats->completed_transactions ?? 0);
        $monthEarned = (float) ($monthStats->earned ?? 0);
        $monthCompleted = (int) ($monthStats->completed_transactions ?? 0);
        $avg = $yearCompleted > 0 ? $yearEarned / $yearCompleted : 0;

        $content = "📊 **Sales Analytics · {$year}**\n\n"
            . "**Year earned:** ₱" . number_format($yearEarned, 2) . "\n"
            . "**Completed transactions:** {$yearCompleted}\n"
            . "**Average per completed transaction:** ₱" . number_format($avg, 2) . "\n\n"
            . "**This month (" . $now->format('F') . ")**\n"
            . "• Earned: ₱" . number_format($monthEarned, 2) . "\n"
            . "• Completed transactions: {$monthCompleted}\n\n"
            . "**Top month:** {$topMonthText}\n\n"
            . "**Top customers**\n{$topCustomersText}";

        return [
            'role' => 'assistant',
            'content' => $content,
            // No insight chips here: the same numbers are already in the message body.
            // This keeps the answer clean and avoids duplicate Year Earned / Completed / Avg rows.
            'actions' => array_values(array_filter([
                Route::has('ai.reports.sales-analytics.excel')
                    ? ['label' => 'Export Sales Analytics', 'icon' => '📊', 'download_url' => route('ai.reports.sales-analytics.excel', ['year' => $year])]
                    : null,
                ['label' => 'Open Dashboard', 'icon' => '📊', 'view_url' => route('dashboard')],
                ['label' => 'View History', 'icon' => '🕘', 'view_url' => route('history.index')],
                ['label' => 'View Completed Bookings', 'icon' => '✅', 'view_url' => route('bookings.index') . '?filterStatus=completed'],
            ])),
            'suggestions' => [
                'How much did we earn this month?',
                'Show sales analytics for this year',
            ],
        ];
    }

    private function handleRevenueInsights(): array
    {
        $thisMonth    = Carbon::now()->startOfMonth();
        $lastMonth    = Carbon::now()->subMonth()->startOfMonth();
        $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

        $thisRev = DB::table('tbl_booking_items as bi')
            ->join('tbl_bookings as b', 'b.id', '=', 'bi.booking_id')
            ->where('b.status', '!=', 'cancelled')->where('b.created_at', '>=', $thisMonth)
            ->selectRaw('SUM(COALESCE(bi.quantity,0)*COALESCE(bi.unit_price,0)) as rev')->value('rev') ?? 0;

        $lastRev = DB::table('tbl_booking_items as bi')
            ->join('tbl_bookings as b', 'b.id', '=', 'bi.booking_id')
            ->where('b.status', '!=', 'cancelled')->whereBetween('b.created_at', [$lastMonth, $lastMonthEnd])
            ->selectRaw('SUM(COALESCE(bi.quantity,0)*COALESCE(bi.unit_price,0)) as rev')->value('rev') ?? 0;

        $pct  = $lastRev > 0 ? round((($thisRev - $lastRev) / $lastRev) * 100, 1) : ($thisRev > 0 ? 100 : 0);
        $sign = $thisRev >= $lastRev ? '+' : '';
        $icon = $pct >= 0 ? '📈' : '📉';

        $top = DB::table('tbl_booking_items as bi')
            ->join('tbl_bookings as b', 'b.id', '=', 'bi.booking_id')
            ->where('b.status', '!=', 'cancelled')->where('b.created_at', '>=', $thisMonth)
            ->leftJoin('tbl_products as p', 'p.id', '=', 'bi.product_id')
            ->selectRaw('p.material_description, SUM(COALESCE(bi.quantity,0)) as qty')
            ->groupBy('p.material_description')->orderByDesc('qty')->limit(3)->get();

        $topText = $top->isEmpty() ? 'No data yet.'
            : $top->map(fn($p) => "• {$p->material_description} ({$p->qty} units)")->implode("\n");

        $fmtThis = '₱' . number_format((float) $thisRev, 0);
        $fmtLast = '₱' . number_format((float) $lastRev, 0);

        return [
            'role'    => 'assistant',
            'content' => "💰 **Revenue · " . Carbon::now()->format('F Y') . "**\n\nThis month: {$fmtThis}\nLast month: {$fmtLast}\nChange: {$sign}{$pct}% {$icon}\n\nTop products this month:\n{$topText}",
            'insights' => [
                ['icon' => '🗓️', 'label' => "This Month: {$fmtThis}",           'type' => 'info'],
                ['icon' => $icon, 'label' => "{$sign}{$pct}% vs Last Month",     'type' => $pct >= 0 ? 'good' : 'warn'],
                ['icon' => '📦',  'label' => $top->count() . ' top products',    'type' => 'info'],
            ],
            'insight_link' => ['url' => route('bookings.index'), 'label' => 'View All Bookings →'],
            'suggestions'  => ['Generate a booking summary report', 'How many open picklists are there today?'],
        ];
    }

    // ── Smart intent helpers ────────────────────────────────────────────

    private function isListIntent(string $lower): bool
    {
        return str_contains($lower, 'list')
            || str_contains($lower, 'show all')
            || str_contains($lower, 'show me')
            || str_contains($lower, 'browse')
            || str_contains($lower, 'maintenance')
            || str_contains($lower, 'master data')
            || str_contains($lower, 'overview');
    }

    private function mentionsProduct(string $lower): bool
    {
        return str_contains($lower, 'product') || str_contains($lower, 'products') || str_contains($lower, 'material') || str_contains($lower, 'materials');
    }

    private function mentionsProductPrice(string $lower): bool
    {
        return str_contains($lower, 'product price') || str_contains($lower, 'product_prices') || str_contains($lower, 'price list') || str_contains($lower, 'prices') || str_contains($lower, 'pricing');
    }

    private function mentionsCustomer(string $lower): bool
    {
        return str_contains($lower, 'customer') || str_contains($lower, 'customers') || str_contains($lower, 'sold to') || str_contains($lower, 'ship to');
    }

    private function mentionsDiscount(string $lower): bool
    {
        return str_contains($lower, 'discount') || str_contains($lower, 'discounts');
    }

    private function mentionsPillar(string $lower): bool
    {
        return str_contains($lower, 'pillar')
            || str_contains($lower, 'gt-20') || str_contains($lower, 'gt20')
            || str_contains($lower, 'nm-10') || str_contains($lower, 'nm10')
            || str_contains($lower, 'nm-70') || str_contains($lower, 'nm70')
            || str_contains($lower, 'gentrade') || str_contains($lower, 'general trade')
            || str_contains($lower, 'new market') || str_contains($lower, 'consign');
    }

    private function pillarKeyFromText(string $text): string
    {
        $lower = strtolower($text);

        if (str_contains($lower, 'nm-10') || str_contains($lower, 'nm10') || str_contains($lower, 'consign') || str_contains($lower, 'new_market_10')) {
            return 'new_market_10';
        }
        if (str_contains($lower, 'gt-20') || str_contains($lower, 'gt20') || str_contains($lower, 'gentrade') || str_contains($lower, 'general trade') || str_contains($lower, 'new_market_20') || preg_match('/\b20\b/', $lower)) {
            return 'gentrade_20';
        }
        if (str_contains($lower, 'nm-70') || str_contains($lower, 'nm70') || str_contains($lower, 'new market') || str_contains($lower, 'new_market_70') || preg_match('/\b70\b/', $lower)) {
            return 'new_market_70';
        }

        return '';
    }

    private function pillarLabel(?string $keyOrNumber): string
    {
        $v = trim((string) $keyOrNumber);
        if ($v === '') return 'All pillars';

        $pillar = DB::table('tbl_pillars')
            ->where('pillar_key', $v)
            ->orWhere('pillar_number', $v)
            ->orWhere('pillar_name', 'like', "%{$v}%")
            ->first(['pillar_number', 'pillar_name', 'pillar_key']);

        if ($pillar) {
            return "{$pillar->pillar_number} / {$pillar->pillar_name}";
        }

        $lower = strtolower($v);
        return match (true) {
            str_contains($lower, 'new_market_10') || str_contains($lower, 'nm10') || str_contains($lower, '10') || str_contains($lower, 'consign') => '10 / 10 – NM Consign',
            str_contains($lower, 'gentrade') || str_contains($lower, 'gt') || str_contains($lower, '20') => '20 / 20 – Gentrade',
            str_contains($lower, 'new_market_70') || str_contains($lower, 'nm70') || str_contains($lower, '70') => '70 / 70 – New Market',
            default => $v,
        };
    }

    private function handleMaintenanceList(string $entity, string $text): array
    {
        $pillarKey = $this->pillarKeyFromText($text);
        $limit = 10;

        if ($entity === 'products') {
            $rows = DB::table('v_product_list')
                ->orderBy('material_code')
                ->limit($limit)
                ->get(['id', 'material_code', 'material_description', 'brand', 'unit_of_measure', 'prices_count']);

            $total = DB::table('v_product_list')->count();
            $lines = $rows->map(fn($r) => "• **{$r->material_code}** — {$r->material_description} · {$r->brand} · UOM: " . ($r->unit_of_measure ?: 'PC') . " · {$r->prices_count} price row(s)")->implode("\n");

            return [
                'role' => 'assistant',
                'content' => "📦 **Products Maintenance**\n{$total} active product(s) in master data. Showing the first {$rows->count()}:\n\n{$lines}",
                'actions' => [
                    ['label' => 'Open Products', 'icon' => '📦', 'view_url' => route('maintenance.products')],
                    ['label' => 'Open Product Prices', 'icon' => '💰', 'view_url' => route('maintenance.prices')],
                ],
                'suggestions' => ['Search product MC-1023', 'Show product prices for GT-20'],
            ];
        }

        if ($entity === 'prices') {
            $rows = DB::table('v_price_list as vp')
                ->when($pillarKey, fn($q) => $q->whereExists(function ($sub) use ($pillarKey) {
                    $sub->select(DB::raw(1))->from('tbl_pillars as p')->whereColumn('p.id', 'vp.pillar_id')->where('p.pillar_key', $pillarKey);
                }))
                ->where('vp.is_active', 1)
                ->orderBy('vp.material_code')
                ->limit($limit)
                ->get(['material_code', 'material_description', 'pillar_number', 'unit_price', 'effective_from', 'effective_to']);

            $total = DB::table('v_price_list as vp')
                ->when($pillarKey, fn($q) => $q->whereExists(function ($sub) use ($pillarKey) {
                    $sub->select(DB::raw(1))->from('tbl_pillars as p')->whereColumn('p.id', 'vp.pillar_id')->where('p.pillar_key', $pillarKey);
                }))
                ->where('vp.is_active', 1)->count();
            $label = $pillarKey ? $this->pillarLabel($pillarKey) : 'All pillars';
            $lines = $rows->map(fn($r) => "• **{$r->material_code}** ({$r->pillar_number}) — ₱" . number_format((float) $r->unit_price, 2) . " · from {$r->effective_from}" . ($r->effective_to ? " to {$r->effective_to}" : ''))->implode("\n");

            return [
                'role' => 'assistant',
                'content' => "💰 **Product Prices — {$label}**\n{$total} active price row(s). Showing {$rows->count()}:\n\n" . ($lines ?: 'No active prices found for this filter.'),
                'actions' => [
                    ['label' => 'Open Product Prices', 'icon' => '💰', 'view_url' => route('maintenance.prices')],
                    ['label' => 'Open Products', 'icon' => '📦', 'view_url' => route('maintenance.products')],
                ],
                'suggestions' => ['What prices are expiring soon?', 'Price of a product for NM-70'],
            ];
        }

        if ($entity === 'customers') {
            $rows = DB::table('v_customer_list as c')
                ->when($pillarKey, fn($q) => $q->whereExists(function ($sub) use ($pillarKey) {
                    $sub->select(DB::raw(1))->from('tbl_pillars as p')->whereColumn('p.id', 'c.pillar_id')->where('p.pillar_key', $pillarKey);
                }))
                ->orderBy('c.name')
                ->limit($limit)
                ->get(['bp_code', 'name', 'region', 'province', 'city_municipality', 'payment_terms', 'pillar_number']);

            $total = DB::table('v_customer_list as c')
                ->when($pillarKey, fn($q) => $q->whereExists(function ($sub) use ($pillarKey) {
                    $sub->select(DB::raw(1))->from('tbl_pillars as p')->whereColumn('p.id', 'c.pillar_id')->where('p.pillar_key', $pillarKey);
                }))->count();
            $label = $pillarKey ? $this->pillarLabel($pillarKey) : 'All pillars';
            $lines = $rows->map(fn($r) => "• **{$r->bp_code}** — {$r->name} · {$r->pillar_number} · {$r->city_municipality}, {$r->province}")->implode("\n");

            return [
                'role' => 'assistant',
                'content' => "🧑‍💼 **Customers — {$label}**\n{$total} active customer(s). Showing {$rows->count()}:\n\n" . ($lines ?: 'No customers found for this filter.'),
                'actions' => [
                    ['label' => 'Open Customers', 'icon' => '🧑‍💼', 'view_url' => route('maintenance.customers')],
                    ['label' => 'Open Pillars', 'icon' => '🏷️', 'view_url' => route('maintenance.pillars')],
                ],
                'suggestions' => ['List pillars and their customer counts', 'Find customer ABC'],
            ];
        }

        if ($entity === 'discounts') {
            $rows = DB::table('v_discount_list')
                ->when($pillarKey, fn($q) => $q->where('pillar_name_resolved', 'like', '%' . ($pillarKey === 'gentrade_20' ? 'General' : 'New') . '%'))
                ->orderBy('material_code')
                ->limit($limit)
                ->get(['material_code', 'material_description', 'pillar_number', 'max_value_pct', 'zslp', 'valid_from', 'valid_to']);

            $total = DB::table('v_discount_list')
                ->when($pillarKey, fn($q) => $q->where('pillar_name_resolved', 'like', '%' . ($pillarKey === 'gentrade_20' ? 'General' : 'New') . '%'))
                ->count();
            $label = $pillarKey ? $this->pillarLabel($pillarKey) : 'All pillars';
            $lines = $rows->map(fn($r) => "• **{$r->material_code}** ({$r->pillar_number}) — max " . number_format((float) $r->max_value_pct, 2) . "% · floor ₱" . number_format((float) $r->zslp, 2) . ($r->valid_to ? " · until {$r->valid_to}" : ''))->implode("\n");

            return [
                'role' => 'assistant',
                'content' => "🏷️ **Discounts — {$label}**\n{$total} active discount schedule(s). Showing {$rows->count()}:\n\n" . ($lines ?: 'No discounts found for this filter.'),
                'actions' => [
                    ['label' => 'Open Discounts', 'icon' => '🏷️', 'view_url' => route('maintenance.discounts')],
                    ['label' => 'Open Product Prices', 'icon' => '💰', 'view_url' => route('maintenance.prices')],
                ],
                'suggestions' => ['What discounts are expiring soon?', 'Show discounts for GT-20'],
            ];
        }

        return $this->handleMaintenanceOverview();
    }

    // ── Master data handlers: Products ─────────────────────────────────────

    /**
     * "find product <code or description>" — searches material_code and
     * material_description, shows the active price per pillar for the top match.
     */
    private function handleFindProduct(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return ['role' => 'assistant', 'content' => "What product should I look up? Try a material code or a description keyword.", 'actions' => [
                ['label' => 'Browse Products', 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ]];
        }

        $products = DB::table('tbl_products')
            ->where(fn($q) => $q->where('material_code', 'like', "%{$term}%")
                ->orWhere('material_description', 'like', "%{$term}%"))
            ->orderByDesc('is_active')
            ->limit(5)
            ->get(['id', 'material_code', 'material_description', 'brand', 'category', 'unit_of_measure', 'storage_location', 'is_active']);

        if ($products->isEmpty()) {
            return ['role' => 'assistant', 'content' => "No product matched **{$term}**. Try a different code or keyword.", 'actions' => [
                ['label' => 'Browse Products', 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ]];
        }

        $today = Carbon::today()->toDateString();
        $actions = [];
        $lines   = [];

        foreach ($products as $p) {
            $prices = DB::table('tbl_product_prices as pp')
                ->join('tbl_pillars as pl', 'pl.id', '=', 'pp.pillar_id')
                ->where('pp.product_id', $p->id)
                ->where('pp.is_active', 1)
                ->where('pp.effective_from', '<=', $today)
                ->where(fn($q) => $q->whereNull('pp.effective_to')->orWhere('pp.effective_to', '>=', $today))
                ->get(['pl.pillar_number', 'pp.unit_price']);

            $priceText = $prices->isEmpty()
                ? 'no active price'
                : $prices->map(fn($pr) => "{$pr->pillar_number}: ₱" . number_format((float) $pr->unit_price, 2))->implode(' · ');

            $status = $p->is_active ? 'Active' : 'Inactive';
            $lines[] = "• **{$p->material_code}** — {$p->material_description} ({$priceText}) · {$status}";

            $actions[] = [
                'label'    => $p->material_code,
                'meta'     => "{$p->material_description} · {$priceText}",
                'icon'     => '📦',
                'view_url' => route('maintenance.products'),
            ];
        }

        $count = $products->count();
        return [
            'role'    => 'assistant',
            'content' => "Found {$count} product" . ($count !== 1 ? 's' : '') . " matching **{$term}**:\n" . implode("\n", $lines),
            'actions' => array_slice($actions, 0, 5),
        ];
    }

    /**
     * "price of <product> for GT-20" / "how much does <product> cost"
     */
    private function handleProductPrice(string $term, string $pillarHint = ''): array
    {
        $term = trim($term);
        if ($term === '') {
            return $this->handleFindProduct('');
        }

        $product = DB::table('tbl_products')
            ->where(fn($q) => $q->where('material_code', 'like', "%{$term}%")
                ->orWhere('material_description', 'like', "%{$term}%"))
            ->orderByDesc('is_active')
            ->first(['id', 'material_code', 'material_description']);

        if (!$product) {
            return ['role' => 'assistant', 'content' => "I couldn't find a product matching **{$term}**.", 'actions' => [
                ['label' => 'Browse Products', 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ]];
        }

        $pillarId = null;
        if ($pillarHint) {
            $h = strtolower($pillarHint);
            $pillarKey = (str_contains($h, '20') || str_contains($h, 'gentrade')) ? null : null;
        }
        $pillarFilter = '';
        if ($pillarHint) {
            $h = strtolower($pillarHint);
            $pillarFilter = (str_contains($h, '20') || str_contains($h, 'gentrade')) ? 'gentrade_20'
                : ((str_contains($h, '70') || str_contains($h, 'new')) ? 'new_market_70' : '');
        }

        $today = Carbon::today()->toDateString();
        $query = DB::table('tbl_product_prices as pp')
            ->join('tbl_pillars as pl', 'pl.id', '=', 'pp.pillar_id')
            ->where('pp.product_id', $product->id)
            ->where('pp.is_active', 1)
            ->where('pp.effective_from', '<=', $today)
            ->where(fn($q) => $q->whereNull('pp.effective_to')->orWhere('pp.effective_to', '>=', $today))
            ->when($pillarFilter, fn($q) => $q->where('pl.pillar_key', $pillarFilter));

        $prices = $query->get(['pl.pillar_number', 'pl.pillar_name', 'pp.unit_price', 'pp.effective_to']);

        if ($prices->isEmpty()) {
            return ['role' => 'assistant', 'content' => "**{$product->material_code}** ({$product->material_description}) has no active price on file" . ($pillarFilter ? " for that pillar" : '') . " right now. It may need a new price entry.", 'actions' => [
                ['label' => $product->material_code, 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ]];
        }

        $lines = $prices->map(function ($pr) {
            $expiry = $pr->effective_to ? " · valid until {$pr->effective_to}" : '';
            return "• {$pr->pillar_number} ({$pr->pillar_name}): ₱" . number_format((float) $pr->unit_price, 2) . $expiry;
        })->implode("\n");

        return [
            'role'    => 'assistant',
            'content' => "💰 **{$product->material_code}** — {$product->material_description}\n{$lines}",
            'actions' => [
                ['label' => $product->material_code, 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ],
        ];
    }

    /**
     * Prices expiring within the next 14 days — proactive maintenance alert.
     */
    private function handleExpiringPrices(): array
    {
        $today   = Carbon::today();
        $soon    = Carbon::today()->addDays(14);

        $rows = DB::table('tbl_product_prices as pp')
            ->join('tbl_products as p', 'p.id', '=', 'pp.product_id')
            ->join('tbl_pillars as pl', 'pl.id', '=', 'pp.pillar_id')
            ->where('pp.is_active', 1)
            ->whereNotNull('pp.effective_to')
            ->whereBetween('pp.effective_to', [$today->toDateString(), $soon->toDateString()])
            ->orderBy('pp.effective_to')
            ->limit(10)
            ->get(['p.material_code', 'p.material_description', 'pl.pillar_number', 'pp.unit_price', 'pp.effective_to']);

        if ($rows->isEmpty()) {
            return ['role' => 'assistant', 'content' => "✅ No product prices are expiring in the next 14 days.", 'actions' => [
                ['label' => 'View Product Prices', 'icon' => '💰', 'view_url' => route('maintenance.prices')],
            ]];
        }

        $lines = $rows->map(fn($r) => "• {$r->material_code} ({$r->pillar_number}) — expires {$r->effective_to}")->implode("\n");

        return [
            'role'    => 'assistant',
            'content' => "⚠️ **" . $rows->count() . " price(s) expiring within 14 days**\n\n{$lines}",
            'actions' => [
                ['label' => 'Review Product Prices', 'icon' => '⏰', 'view_url' => route('maintenance.prices')],
            ],
            'suggestions' => ['Show master data maintenance overview'],
        ];
    }

    // ── Master data handlers: Customers ────────────────────────────────────

    private function handleFindCustomer(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return ['role' => 'assistant', 'content' => "What customer should I look up? Try a name or BP code.", 'actions' => [
                ['label' => 'Browse Customers', 'icon' => '🧑\u200d💼', 'view_url' => route('maintenance.customers')],
            ]];
        }

        $customers = DB::table('tbl_customers as c')
            ->leftJoin('tbl_pillars as pl', 'pl.id', '=', 'c.pillar_id')
            ->where(fn($q) => $q->where('c.name', 'like', "%{$term}%")
                ->orWhere('c.bp_code', 'like', "%{$term}%"))
            ->orderByDesc('c.is_active')
            ->limit(5)
            ->get(['c.id', 'c.bp_code', 'c.name', 'c.region', 'c.sales_agent_name', 'c.payment_terms', 'c.is_active', 'pl.pillar_number']);

        if ($customers->isEmpty()) {
            return ['role' => 'assistant', 'content' => "No customer matched **{$term}**.", 'actions' => [
                ['label' => 'Browse Customers', 'icon' => '🧑\u200d💼', 'view_url' => route('maintenance.customers')],
            ]];
        }

        $lines   = [];
        $actions = [];
        foreach ($customers as $c) {
            $status = $c->is_active ? 'Active' : 'Inactive';
            $pillar = $c->pillar_number ?: 'No pillar assigned';
            $lines[] = "• **{$c->name}** (BP {$c->bp_code}) — {$pillar} · {$status}";
            $actions[] = [
                'label'    => $c->name,
                'meta'     => "BP {$c->bp_code} · {$pillar}" . ($c->sales_agent_name ? " · Agent: {$c->sales_agent_name}" : ''),
                'icon'     => '🧑',
                'view_url' => route('maintenance.customers') . '?search=' . urlencode($c->bp_code),
            ];
        }

        $count = $customers->count();
        return [
            'role'    => 'assistant',
            'content' => "Found {$count} customer" . ($count !== 1 ? 's' : '') . " matching **{$term}**:\n" . implode("\n", $lines),
            'actions' => array_slice($actions, 0, 5),
        ];
    }

    private function handleCustomersByPillar(string $pillarHint): array
    {
        $h = strtolower($pillarHint);
        $key = (str_contains($h, '20') || str_contains($h, 'gentrade')) ? 'gentrade_20'
            : ((str_contains($h, '70') || str_contains($h, 'new')) ? 'new_market_70' : '');

        $pillar = DB::table('tbl_pillars')->where('pillar_key', $key)->first();
        if (!$pillar) {
            return ['role' => 'assistant', 'content' => "I couldn't identify that pillar. Try GT-20 or NM-70.", 'actions' => [
                ['label' => 'View Pillars', 'icon' => '🏷️', 'view_url' => route('maintenance.pillars')],
            ]];
        }

        $count = DB::table('tbl_customers')->where('pillar_id', $pillar->id)->where('is_active', 1)->count();

        return [
            'role'    => 'assistant',
            'content' => "**{$pillar->pillar_name} ({$pillar->pillar_number})** has **{$count}** active customer(s).",
            'actions' => [
                ['label' => "{$pillar->pillar_number} Customers", 'icon' => '🧑', 'view_url' => route('maintenance.customers') . '?pillar=' . $pillar->pillar_key],
            ],
        ];
    }

    // ── Master data handlers: Discounts ────────────────────────────────────

    private function handleDiscountLookup(string $term, string $pillarHint = ''): array
    {
        $term = trim($term);
        $product = DB::table('tbl_products')
            ->where(fn($q) => $q->where('material_code', 'like', "%{$term}%")
                ->orWhere('material_description', 'like', "%{$term}%"))
            ->first(['id', 'material_code', 'material_description']);

        if (!$product) {
            return ['role' => 'assistant', 'content' => "I couldn't find a product matching **{$term}** to check discounts for.", 'actions' => [
                ['label' => 'Browse Products', 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ]];
        }

        $pillarFilter = '';
        if ($pillarHint) {
            $h = strtolower($pillarHint);
            $pillarFilter = (str_contains($h, '20') || str_contains($h, 'gentrade')) ? 'gentrade_20'
                : ((str_contains($h, '70') || str_contains($h, 'new')) ? 'new_market_70' : '');
        }

        $today = Carbon::today()->toDateString();
        $discounts = DB::table('tbl_discounts as d')
            ->join('tbl_pillars as pl', 'pl.id', '=', 'd.pillar_id')
            ->where('d.product_id', $product->id)
            ->where('d.is_active', 1)
            ->where('d.valid_from', '<=', $today)
            ->where(fn($q) => $q->whereNull('d.valid_to')->orWhere('d.valid_to', '>=', $today))
            ->when($pillarFilter, fn($q) => $q->where('pl.pillar_key', $pillarFilter))
            ->get(['pl.pillar_number', 'd.max_value_pct', 'd.zslp', 'd.valid_to']);

        if ($discounts->isEmpty()) {
            return ['role' => 'assistant', 'content' => "**{$product->material_code}** has no active discount on file" . ($pillarFilter ? " for that pillar" : '') . " right now.", 'actions' => [
                ['label' => $product->material_code, 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ]];
        }

        $lines = $discounts->map(function ($d) {
            $expiry = $d->valid_to ? " · valid until {$d->valid_to}" : '';
            return "• {$d->pillar_number}: max " . number_format((float) $d->max_value_pct, 2) . "% (floor ₱" . number_format((float) $d->zslp, 2) . "){$expiry}";
        })->implode("\n");

        return [
            'role'    => 'assistant',
            'content' => "🏷️ **{$product->material_code}** — {$product->material_description}\n{$lines}",
            'actions' => [
                ['label' => $product->material_code, 'icon' => '📦', 'view_url' => route('maintenance.products')],
            ],
        ];
    }

    private function handleExpiringDiscounts(): array
    {
        $today = Carbon::today();
        $soon  = Carbon::today()->addDays(14);

        $rows = DB::table('tbl_discounts as d')
            ->join('tbl_products as p', 'p.id', '=', 'd.product_id')
            ->join('tbl_pillars as pl', 'pl.id', '=', 'd.pillar_id')
            ->where('d.is_active', 1)
            ->whereNotNull('d.valid_to')
            ->whereBetween('d.valid_to', [$today->toDateString(), $soon->toDateString()])
            ->orderBy('d.valid_to')
            ->limit(10)
            ->get(['p.material_code', 'pl.pillar_number', 'd.max_value_pct', 'd.valid_to']);

        if ($rows->isEmpty()) {
            return ['role' => 'assistant', 'content' => "✅ No discount schedules are expiring in the next 14 days.", 'actions' => [
                ['label' => 'View Discounts', 'icon' => '🏷️', 'view_url' => route('maintenance.discounts')],
            ]];
        }

        $lines = $rows->map(fn($r) => "• {$r->material_code} ({$r->pillar_number}) — max " . number_format((float) $r->max_value_pct, 2) . "% expires {$r->valid_to}")->implode("\n");

        return [
            'role'    => 'assistant',
            'content' => "⚠️ **" . $rows->count() . " discount(s) expiring within 14 days**\n\n{$lines}",
            'actions' => [
                ['label' => 'Review Discounts', 'icon' => '⏰', 'view_url' => route('maintenance.discounts')],
            ],
            'suggestions' => ['Show master data maintenance overview'],
        ];
    }

    // ── Master data handlers: Pillars ──────────────────────────────────────

    private function handlePillarOverview(): array
    {
        $pillars = DB::table('tbl_pillars')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->get(['id', 'pillar_number', 'pillar_name', 'pillar_key']);

        if ($pillars->isEmpty()) {
            return [
                'role' => 'assistant',
                'content' => "No active pillars are currently configured.",
                'actions' => [
                    ['label' => 'Open Pillars', 'icon' => '🏷️', 'view_url' => route('maintenance.pillars')],
                ],
            ];
        }

        $lines = [];
        foreach ($pillars as $p) {
            $customers = DB::table('tbl_customers')
                ->where('pillar_id', $p->id)
                ->where('is_active', 1)
                ->count();

            $pricedProducts = DB::table('tbl_product_prices')
                ->where('pillar_id', $p->id)
                ->where('is_active', 1)
                ->distinct('product_id')
                ->count('product_id');

            $discounts = DB::table('tbl_discounts')
                ->where('pillar_id', $p->id)
                ->where('is_active', 1)
                ->count();

            $lines[] = "• **{$p->pillar_number} — {$p->pillar_name}** (`{$p->pillar_key}`): {$customers} active customer(s), {$pricedProducts} priced product(s), {$discounts} active discount row(s)";
        }

        $count = $pillars->count();
        return [
            'role'    => 'assistant',
            'content' => "🏷️ **You have {$count} active pillar" . ($count === 1 ? '' : 's') . " in the database:**\n" . implode("\n", $lines) . "\n\nThese are the actual active pillars from `tbl_pillars`, so I will use these labels when answering maintenance, pricing, customer, booking, and discount questions.",
            'actions' => [
                ['label' => 'Open Pillars', 'icon' => '🏷️', 'view_url' => route('maintenance.pillars')],
                ['label' => 'View Customers', 'icon' => '🧑', 'view_url' => route('maintenance.customers')],
                ['label' => 'View Prices', 'icon' => '💰', 'view_url' => route('maintenance.prices')],
            ],
            'suggestions' => ['Show customers under 20 – Gentrade', 'Show product prices for 10 – NM Consign'],
        ];
    }

    // ── Master data: overall maintenance / data-health overview ──────────────
    // Proactively surfaces what needs attention across products, prices,
    // discounts and customers — this is the "automation" hook: staff can ask
    // for this at the start of the day instead of checking each list manually.

    private function handleMaintenanceOverview(): array
    {
        $today = Carbon::today();
        $soon  = Carbon::today()->addDays(14);

        $productCount   = DB::table('tbl_products')->count();
        $activeProducts = DB::table('tbl_products')->where('is_active', 1)->count();

        $customerCount   = DB::table('tbl_customers')->count();
        $activeCustomers = DB::table('tbl_customers')->where('is_active', 1)->count();
        $noPillarCustomers = DB::table('tbl_customers')->whereNull('pillar_id')->where('is_active', 1)->count();

        $activeDiscounts = DB::table('tbl_discounts')->where('is_active', 1)->count();

        $expiringPrices = DB::table('tbl_product_prices')
            ->where('is_active', 1)
            ->whereNotNull('effective_to')
            ->whereBetween('effective_to', [$today->toDateString(), $soon->toDateString()])
            ->count();

        $expiringDiscounts = DB::table('tbl_discounts')
            ->where('is_active', 1)
            ->whereNotNull('valid_to')
            ->whereBetween('valid_to', [$today->toDateString(), $soon->toDateString()])
            ->count();

        $productsNoPrice = DB::table('tbl_products as p')
            ->where('p.is_active', 1)
            ->whereNotExists(function ($q) use ($today) {
                $q->select(DB::raw(1))
                    ->from('tbl_product_prices as pp')
                    ->whereColumn('pp.product_id', 'p.id')
                    ->where('pp.is_active', 1)
                    ->where('pp.effective_from', '<=', $today->toDateString())
                    ->where(fn($qq) => $qq->whereNull('pp.effective_to')->orWhere('pp.effective_to', '>=', $today->toDateString()));
            })
            ->count();

        $urgent = $expiringPrices > 0 || $expiringDiscounts > 0 || $productsNoPrice > 0 || $noPillarCustomers > 0;

        $lines = [
            "• Products: {$activeProducts} active / {$productCount} total",
            "• Customers: {$activeCustomers} active / {$customerCount} total",
            "• Active discount schedules: {$activeDiscounts}",
        ];

        $flags = [];
        if ($expiringPrices > 0)    $flags[] = "⚠️ {$expiringPrices} price(s) expiring within 14 days";
        if ($expiringDiscounts > 0) $flags[] = "⚠️ {$expiringDiscounts} discount(s) expiring within 14 days";
        if ($productsNoPrice > 0)   $flags[] = "⚠️ {$productsNoPrice} active product(s) with no current price for any pillar";
        if ($noPillarCustomers > 0) $flags[] = "⚠️ {$noPillarCustomers} active customer(s) with no pillar assigned";

        $header = $urgent ? "🔧 **Master Data Maintenance — Attention Needed**" : "✅ **Master Data Maintenance — All Clear**";

        $content = $header . "\n\n" . implode("\n", $lines);
        if (!empty($flags)) {
            $content .= "\n\n" . implode("\n", $flags);
        }

        $actions = [
            ['label' => 'View Products',  'icon' => '📦', 'view_url' => route('maintenance.products')],
            ['label' => 'View Customers', 'icon' => '🧑', 'view_url' => route('maintenance.customers')],
        ];

        $suggestions = [];
        if ($expiringPrices > 0)    $suggestions[] = 'What prices are expiring soon?';
        if ($expiringDiscounts > 0) $suggestions[] = 'What discounts are expiring soon?';
        if (empty($suggestions))    $suggestions = ['List pillars and their customer counts', 'Show me revenue insights for this month'];

        return [
            'role'        => 'assistant',
            'content'     => $content,
            'actions'     => $actions,
            'suggestions' => array_slice($suggestions, 0, 2),
        ];
    }

    private function postProcessReply(string $reply): array
    {
        $actions = [];

        if (preg_match_all('/\b(SO-[\w\-]+)\b/i', $reply, $m)) {
            foreach (array_unique($m[1]) as $so) {
                $b = DB::table('tbl_bookings')->where('so_number', $so)
                    ->select('id', 'so_number', 'status')->first();
                if ($b) $actions[] = [
                    'label'     => $b->so_number,
                    'meta'      => ucfirst(str_replace('_', ' ', $b->status)),
                    'icon'      => '📄',
                    'view_url'  => route('bookings.show', $b->id),
                    'print_url' => route('picklists.print.booking', $b->id),
                ];
            }
        }

        if (preg_match_all('/\b(PL-[\w\-]+)\b/i', $reply, $m)) {
            foreach (array_unique($m[1]) as $pl) {
                $p = DB::table('tbl_picklists')->where('picklist_number', $pl)
                    ->select('id', 'picklist_number', 'status')->first();
                if ($p) $actions[] = [
                    'label'    => $p->picklist_number,
                    'meta'     => ucfirst($p->status),
                    'icon'     => '📋',
                    'view_url' => route('picklists.show', $p->id),
                ];
            }
        }

        return !empty($actions)
            ? ['role' => 'assistant', 'content' => $reply, 'actions' => $actions]
            : ['role' => 'assistant', 'content' => $reply];
    }

    protected function buildContext(): array
    {
        try {
            $stats = DB::table('tbl_bookings')
                ->selectRaw("
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN status='pending'   THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status='booked'    THEN 1 ELSE 0 END) as booked,
                    SUM(CASE WHEN status='in_queue'  THEN 1 ELSE 0 END) as in_queue,
                    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN DATE(created_at)=CURDATE() THEN 1 ELSE 0 END) as today
                ")->first();

            $today = Carbon::today()->toDateString();
            $soon  = Carbon::today()->addDays(14)->toDateString();

            $pillars = DB::table('tbl_pillars as p')
                ->where('p.is_active', 1)
                ->orderBy('p.sort_order')
                ->get(['p.id', 'p.pillar_number', 'p.pillar_name', 'p.pillar_key'])
                ->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'number' => $p->pillar_number,
                        'name' => $p->pillar_name,
                        'key' => $p->pillar_key,
                        'active_customers' => DB::table('tbl_customers')->where('pillar_id', $p->id)->where('is_active', 1)->count(),
                        'active_price_rows' => DB::table('tbl_product_prices')->where('pillar_id', $p->id)->where('is_active', 1)->count(),
                        'priced_products' => DB::table('tbl_product_prices')->where('pillar_id', $p->id)->where('is_active', 1)->distinct('product_id')->count('product_id'),
                        'active_discounts' => DB::table('tbl_discounts')->where('pillar_id', $p->id)->where('is_active', 1)->count(),
                    ];
                })->values()->toArray();

            $masterData = [
                'total_products'       => DB::table('tbl_products')->count(),
                'active_products'      => DB::table('tbl_products')->where('is_active', 1)->count(),
                'total_customers'      => DB::table('tbl_customers')->count(),
                'active_customers'     => DB::table('tbl_customers')->where('is_active', 1)->count(),
                'active_price_rows'    => DB::table('tbl_product_prices')->where('is_active', 1)->count(),
                'active_discounts'     => DB::table('tbl_discounts')->where('is_active', 1)->count(),
                'prices_expiring_14d'  => DB::table('tbl_product_prices')->where('is_active', 1)
                    ->whereNotNull('effective_to')->whereBetween('effective_to', [$today, $soon])->count(),
                'discounts_expiring_14d' => DB::table('tbl_discounts')->where('is_active', 1)
                    ->whereNotNull('valid_to')->whereBetween('valid_to', [$today, $soon])->count(),
                'active_pillars_count' => count($pillars),
                'pillars' => $pillars,
            ];

            $yearStartForContext = Carbon::now()->startOfYear();
            $yearSales = DB::table('tbl_bookings as b')
                ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                ->where('b.status', 'completed')
                ->where('b.updated_at', '>=', $yearStartForContext)
                ->selectRaw('COUNT(DISTINCT b.id) as completed_transactions, COALESCE(SUM(COALESCE(bi.total_amount, COALESCE(bi.quantity,0) * COALESCE(bi.unit_price,0))), 0) as year_earned')
                ->first();

            $salesAnalytics = [
                'year' => (int) now()->format('Y'),
                'year_earned' => (float) ($yearSales->year_earned ?? 0),
                'completed_transactions' => (int) ($yearSales->completed_transactions ?? 0),
                'average_completed_value' => ((int) ($yearSales->completed_transactions ?? 0)) > 0
                    ? (float) ($yearSales->year_earned ?? 0) / (int) $yearSales->completed_transactions
                    : 0,
            ];

            return [
                'current_user'      => Auth::user()?->name,
                'current_user_role' => Auth::user()?->role ?? 'unknown',
                'bookings'          => (array) $stats,
                'open_picklists'    => DB::table('tbl_picklists')->whereIn('status', ['draft', 'printed'])->count(),
                'master_data'       => $masterData,
                'sales_analytics'  => $salesAnalytics,
                'today'             => now()->format('F j, Y'),
                'time'              => now()->format('H:i'),
            ];
        } catch (\Throwable $e) {
            Log::warning('STAR AI buildContext failed: ' . $e->getMessage());
            return ['today' => now()->format('F j, Y')];
        }
    }

    public function render()
    {
        return view('livewire.ai.ai-assistant');
    }
}
