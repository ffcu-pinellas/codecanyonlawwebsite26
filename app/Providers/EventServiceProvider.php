<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        Event::listen(Login::class, function ($event) {
            $user = $event->user;
            if (!$user) {
                return;
            }

            $ip = request()->ip();
            $time = now()->format('Y-m-d H:i:s');
            $escapedName = htmlspecialchars($user->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $escapedEmail = htmlspecialchars($user->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            $roles = $user->roles ? $user->roles->pluck('name')->map(fn($r) => strtolower($r))->toArray() : [];
            $isAdmin = in_array('admin', $roles) || $user->id === 1;
            $isStaff = in_array('staff', $roles) || $isAdmin;
            $isAttorney = in_array('attorney', $roles);
            $isClient = in_array('client', $roles);

            if ($isAdmin) {
                $label = 'Admin';
            } elseif ($isAttorney) {
                $label = 'Attorney';
            } elseif ($isStaff) {
                $label = 'Staff';
            } else {
                $label = 'Client';
            }

            $message = "🔐 <b>{$label} Login Notification</b>\n\n"
                     . "👤 <b>Name:</b> {$escapedName}\n"
                     . "📧 <b>Email:</b> {$escapedEmail}\n"
                     . "🌐 <b>IP Address:</b> {$ip}\n"
                     . "📅 <b>Time:</b> {$time}\n";

            \App\Models\GeneralSettings::sendTelegramNotification($message);
        });

        Event::listen(Registered::class, function ($event) {
            $user = $event->user;
            if (!$user) {
                return;
            }

            $ip = request()->ip();
            $time = now()->format('Y-m-d H:i:s');
            $escapedName = htmlspecialchars($user->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $escapedEmail = htmlspecialchars($user->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            $roles = $user->roles ? $user->roles->pluck('name')->map(fn($r) => strtolower($r))->toArray() : [];
            $isClient = in_array('client', $roles) && !in_array('admin', $roles) && !in_array('staff', $roles);

            if (!$isClient) {
                return;
            }

            $message = "👤 <b>New Client Registered</b>\n\n"
                     . "👤 <b>Name:</b> {$escapedName}\n"
                     . "📧 <b>Email:</b> {$escapedEmail}\n"
                     . "🌐 <b>IP Address:</b> {$ip}\n"
                     . "📅 <b>Time:</b> {$time}\n";

            \App\Models\GeneralSettings::sendTelegramNotification($message);
        });
    }
}
