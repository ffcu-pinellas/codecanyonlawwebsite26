<?php
namespace App\Services;

use App\Models\Applicant;
use App\Models\GeneralSettings;

class TelegramRecruitmentService
{
    public static function sendRecruitmentAlert($type, $applicant, $extra = [])
    {
        $name = $applicant->name ?? $applicant->email ?? 'Applicant';
        $email = $applicant->email ?? '';
        $msg = "📋 <b>Recruitment Alert: " . htmlspecialchars((string)$type) . "</b>\n";
        $msg .= "👤 " . htmlspecialchars((string)$name) . " (" . htmlspecialchars((string)$email) . ")\n";
        foreach ($extra as $k => $v) {
            $msg .= htmlspecialchars((string)$k) . ": " . htmlspecialchars((string)$v) . "\n";
        }
        try { GeneralSettings::sendTelegramNotification($msg); } catch (\Throwable $e) {}
    }
}
