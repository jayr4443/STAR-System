<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('star:sync')->hourly();

        $schedule->command('notifications:overdue-bookings')
            ->everyFifteenMinutes();

        // Keeps Aging AR age/days-over/bucket columns current against CURDATE()
        // and notifies CMCU when an invoice newly crosses into an overdue bucket.
        // (Backed up by the DB-level `ev_aging_recalculate` event, when the host
        // permits creating MySQL events — this is the guaranteed path either way.)
        $schedule->command('aging:recalculate')->hourly();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}