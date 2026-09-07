<?php

namespace App\Http\Livewire\AI;

use App\Services\AIService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * AiHistorySummariser — mounts in the HistoryList view.
 * Reads the currently-visible logs and generates a plain-language summary.
 */
class AiHistorySummariser extends Component
{
    public string $dateFrom   = '';
    public string $dateTo     = '';
    public string $tab        = 'completed';

    public bool   $summarising = false;
    public string $summary     = '';
    public string $error       = '';
    public bool   $hasSummary  = false;

    // Stats shown alongside the summary
    public array  $stats       = [];

    public function mount(string $dateFrom = '', string $dateTo = '', string $tab = 'completed'): void
    {
        $this->dateFrom = $dateFrom ?: today()->toDateString();
        $this->dateTo   = $dateTo   ?: today()->toDateString();
        $this->tab      = $tab;
    }

    public function summarise(): void
    {
        if ($this->summarising) return;

        $this->summarising = true;
        $this->error       = '';
        $this->hasSummary  = false;

        try {
            // Fetch logs for the date range
            $logs = DB::table('tbl_logs as l')
                ->leftJoin('tbl_users as u', 'u.id', '=', 'l.performed_by')
                ->whereBetween(DB::raw('DATE(l.created_at)'), [$this->dateFrom, $this->dateTo])
                ->select([
                    'l.action',
                    'l.module',
                    'l.description',
                    'l.remarks',
                    'l.created_at',
                    DB::raw('COALESCE(u.name, "System") as user_name'),
                ])
                ->orderByDesc('l.created_at')
                ->limit(100)
                ->get()
                ->map(fn($r) => (array) $r)
                ->toArray();

            // Compute quick stats
            $this->stats = $this->computeStats($logs);

            if (empty($logs)) {
                $this->summary    = 'No activity found for the selected date range.';
                $this->hasSummary = true;
                $this->summarising = false;
                return;
            }

            $dateRange = $this->dateFrom === $this->dateTo
                ? $this->dateFrom
                : "{$this->dateFrom} to {$this->dateTo}";

            $summary = AIService::summariseLogs($logs, $dateRange);

            if ($summary) {
                $this->summary    = trim($summary);
                $this->hasSummary = true;
            } else {
                $this->error = 'AI summary unavailable. Check AI_API_KEY or HUGGINGFACE_API_KEY in your .env file.';
            }
        } catch (\Throwable $e) {
            $this->error = 'Summary failed: ' . $e->getMessage();
        }

        $this->summarising = false;
    }

    protected function computeStats(array $logs): array
    {
        $actions = collect($logs)->pluck('action');
        return [
            'total'      => count($logs),
            'creates'    => $actions->filter(fn($a) => str_contains($a, 'create'))->count(),
            'edits'      => $actions->filter(fn($a) => str_contains($a, 'edit'))->count(),
            'cancels'    => $actions->filter(fn($a) => str_contains($a, 'cancel'))->count(),
            'deletes'    => $actions->filter(fn($a) => str_contains($a, 'delete'))->count(),
            'prints'     => $actions->filter(fn($a) => str_contains($a, 'print'))->count(),
            'users'      => collect($logs)->pluck('user_name')->unique()->count(),
        ];
    }

    public function clearSummary(): void
    {
        $this->summary    = '';
        $this->hasSummary = false;
        $this->stats      = [];
        $this->error      = '';
    }

    public function render()
    {
        return view('livewire.ai.ai-history-summariser');
    }
}
