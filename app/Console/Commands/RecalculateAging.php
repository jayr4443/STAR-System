<?php

namespace App\Console\Commands;

use App\Models\Aging;
use App\Models\User;
use App\Notifications\AgingOverdueNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Reflected maintenance for the aging module.
 *
 * Run daily (see Kernel::schedule). Recomputes every active aging row's
 * age/days_over/bucket via sp_recalculate_aging(), then notifies CMCU
 * about any invoice that has just crossed from "not yet due" into an
 * overdue bucket since the last run.
 */
class RecalculateAging extends Command
{
    protected $signature = 'aging:recalculate';
    protected $description = 'Recalculate AR aging buckets and notify CMCU of newly overdue invoices';

    public function handle(): int
    {
        DB::statement('CALL sp_recalculate_aging()');

        $newlyOverdue = Aging::where('is_active', true)
            ->where('days_over', '>', 0)
            ->where('notified_overdue', false)
            ->get();

        if ($newlyOverdue->isNotEmpty()) {
            Notification::send(
                User::role('cmcu')->get(),
                new AgingOverdueNotification(
                    $newlyOverdue->count(),
                    (float) $newlyOverdue->sum('remaining_amount')
                )
            );

            Aging::whereIn('id', $newlyOverdue->pluck('id'))->update(['notified_overdue' => true]);
        }

        $this->info("Aging recalculated. {$newlyOverdue->count()} invoice(s) newly overdue.");
        return self::SUCCESS;
    }
}
