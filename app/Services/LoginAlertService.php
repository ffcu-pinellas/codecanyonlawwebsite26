<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LoginAlertService
{
    /**
     * Send a Telegram login alert with IP, geolocation, device and URL.
     * Exactly one alert per authentication: duplicate guard syncs must use
     * App\Services\GuardSession::sync() so they fire no Login event.
     */
    public static function notify(User $user, string $guard, Request $request): void
    {
        $ip = $request->ip() ?: 'Unknown';
        $url = $request->fullUrl();

        $roles = $user->roles ? $user->roles->pluck('name')->map(fn($r) => strtolower($r))->toArray() : [];
        $isAdmin = in_array('admin', $roles) || $user->id === 1;
        $isStaff = in_array('staff', $roles) || $isAdmin;
        $isAttorney = in_array('attorney', $roles);

        $label = $isAdmin ? 'Admin' : ($isAttorney ? 'Attorney' : ($isStaff ? 'Staff' : 'Client'));

        $location = self::resolveLocation($ip);
        $device = self::describeDevice($request->userAgent());

        $message = "🔐 <b>{$label} Login Notification</b>\n\n"
            . "👤 <b>Name:</b> " . htmlspecialchars($user->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
            . "📧 <b>Email:</b> " . htmlspecialchars($user->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
            . "🌐 <b>IP Address:</b> " . htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
            . "📍 <b>Location:</b> " . htmlspecialchars($location, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
            . "💻 <b>Device:</b> " . htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
            . "🔗 <b>URL:</b> " . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
            . "📅 <b>Time:</b> " . now()->format('Y-m-d H:i:s') . "\n";

        \App\Models\GeneralSettings::sendTelegramNotification($message);
    }

    public static function resolveLocation(string $ip): string
    {
        if ($ip === '127.0.0.1' || $ip === '::1' || $ip === '0.0.0.0') {
            return 'Local Host';
        }

        $cacheKey = 'geoip:' . $ip;
        $location = Cache::get($cacheKey);
        if ($location !== null) {
            return $location;
        }

        $location = 'Unknown';
        try {
            $ctx = stream_context_create(['http' => ['timeout' => 2]]);
            $res = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,country,regionName,city", false, $ctx);
            if ($res) {
                $geo = json_decode($res, true);
                if ($geo && ($geo['status'] ?? '') === 'success') {
                    $parts = array_filter([$geo['city'] ?? '', $geo['regionName'] ?? '', $geo['country'] ?? '']);
                    if (!empty($parts)) {
                        $location = implode(', ', $parts);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fall back to Unknown
        }

        Cache::put($cacheKey, $location, now()->addDay());
        return $location;
    }

    public static function describeDevice(?string $userAgent): string
    {
        $ua = $userAgent ?? '';

        $browser = 'Browser';
        if (preg_match('/Edg\//', $ua)) {
            $browser = 'Edge';
        } elseif (preg_match('/OPR\//', $ua)) {
            $browser = 'Opera';
        } elseif (preg_match('/Chrome\//', $ua)) {
            $browser = 'Chrome';
        } elseif (preg_match('/Firefox\//', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/Safari\//', $ua)) {
            $browser = 'Safari';
        }

        if (preg_match('/iPad|Tablet/', $ua)) {
            $deviceType = 'Tablet';
        } elseif (preg_match('/Mobile|Android|iPhone|iPod/', $ua)) {
            $deviceType = 'Mobile';
        } else {
            $deviceType = 'Desktop';
        }

        if (preg_match('/iPhone|iPad|iOS/', $ua)) {
            $os = 'iOS';
        } elseif (preg_match('/Android/', $ua)) {
            $os = 'Android';
        } elseif (preg_match('/Windows NT/', $ua)) {
            $os = 'Windows';
        } elseif (preg_match('/Mac OS X/', $ua)) {
            $os = 'macOS';
        } elseif (preg_match('/Linux/', $ua)) {
            $os = 'Linux';
        } else {
            $os = 'Unknown OS';
        }

        return "{$browser} on {$deviceType} ({$os})";
    }
}