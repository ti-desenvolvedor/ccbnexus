<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('nexus:event-reminders')->dailyAt('07:00');
        $schedule->command('nexus:sync-holidays')->monthlyOn(1, '06:15');
        $schedule->command('activitylog:clean', ['--force'])->weeklyOn(0, '04:00');

        if (config('nexus.backup.enabled')) {
            $schedule->command('backup:clean')->dailyAt('01:30');
            $schedule->command('backup:run')->dailyAt('02:00')->withoutOverlapping();
            $schedule->command('backup:monitor')->dailyAt('03:00');
        }
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
