<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\SendWeeklyDatabaseBackup::class,
        \App\Console\Commands\SendDailyPracticeDigest::class,
        \App\Console\Commands\SendUnreadMessagesDigest::class,
        \App\Console\Commands\SendRecruitmentReminders::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // 1. Weekly Database Backup every Sunday at 23:59
        $schedule->command('practice:weekly-backup')->weeklyOn(0, '23:59');

        // 2. Daily Practice Digest every day at 18:00
        $schedule->command('practice:daily-digest')->dailyAt('18:00');

        // 3. Unread Messages Digest every 5 minutes (staff chat/group reminders at 5+ min, client at 15+ min)
        $schedule->command('messages:notify-unread')->everyFiveMinutes();

        // 4. Daily Recruitment Reminders (24h closing assessments & >48h unreviewed submissions)
        $schedule->command('recruitment:send-reminders')->dailyAt('09:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
