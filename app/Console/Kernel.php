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
        $schedule->command('marketing:send-followups')->everyMinute();
        $schedule->command('ai-chatbot:purge-conversations')->dailyAt('02:30')->withoutOverlapping();
        $schedule->command('queue:work database', ['--stop-when-empty', '--tries=1', '--timeout=120'])->everyMinute()->withoutOverlapping();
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
