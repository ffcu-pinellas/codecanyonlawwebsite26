<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSettings extends Model
{
    use HasFactory;

    protected $fillable = [
        "site_name", "site_tag_line", "site_sub_tag_line", "author_name",
        "company_phone", "company_email", "company_address", "whatsapp_number",
        "telegram_reply_enabled",
        "og_meta_title", "og_meta_description", "og_meta_image",
        "chat_settings", "payment_settings", "kyc_settings"
    ];

    protected $casts = [
        'chat_settings' => 'array',
        'payment_settings' => 'array',
        'kyc_settings' => 'array',
        'telegram_reply_enabled' => 'boolean',
    ];

    /**
     * Dynamic Contact Helpers with environment fallbacks
     */
    public static function getCompanyPhone()
    {
        $setting = static::first();
        return ($setting && !empty($setting->company_phone)) 
            ? $setting->company_phone 
            : env('COMPANY_PHONE', '(216) 230-1837');
    }

    public static function getCompanyEmail()
    {
        $setting = static::first();
        return ($setting && !empty($setting->company_email)) 
            ? $setting->company_email 
            : env('COMPANY_EMAIL', 'support@yourlegalandcpaexpert.store');
    }

    public static function getCompanyAddress()
    {
        $setting = static::first();
        return ($setting && !empty($setting->company_address)) 
            ? $setting->company_address 
            : env('COMPANY_ADDRESS', '582 Professional Way, Financial District, DC');
    }

    public static function getWhatsappNumber()
    {
        $setting = static::first();
        return ($setting && !empty($setting->whatsapp_number)) 
            ? $setting->whatsapp_number 
            : env('WHATSAPP_NUMBER', '+12162301837');
    }

    /**
     * Resolve the company contact block (address, phone, email) with the same
     * precedence used by every email and document letterhead: env override,
     * then the contact page sections, then hardcoded fallbacks.
     *
     * @return array{address:string,phone:string,email:string}
     */
    public static function companyDetails()
    {
        $contactPage = \App\Models\PageSettings::where('name', 'contact')->first();
        $contactInfo = $contactPage ? $contactPage->sections()->where('name', 'contact_info')->first() : null;
        $emailInfo = $contactPage ? $contactPage->sections()->where('name', 'email')->first() : null;

        $address = env('COMPANY_ADDRESS');
        if (!$address && $contactInfo) {
            $parts = array_filter([$contactInfo->line_one, $contactInfo->line_two]);
            if (!empty($parts)) {
                $address = implode(', ', $parts);
            }
        }
        if (!$address) {
            $address = '582 Professional Way, Financial District, DC';
        }

        $phone = env('COMPANY_PHONE');
        if (!$phone && $contactInfo && $contactInfo->line_two && preg_match('/[0-9]/', $contactInfo->line_two)) {
            $phone = $contactInfo->line_two;
        }
        if (!$phone) {
            $phone = '(216) 230-1837';
        }

        $email = env('COMPANY_EMAIL');
        if (!$email && $emailInfo && $emailInfo->line_one) {
            $email = $emailInfo->line_one;
        }
        if (!$email) {
            $email = 'support@yourlegalandcpaexpert.store';
        }

        return compact('address', 'phone', 'email');
    }

    /**
     * Dispatch Telegram notification with optional interactive inline keyboard
     * Returns decoded response array with message_id for reply mapping
     */
    public static function sendTelegramNotification($message, $replyMarkup = null, $targetChatId = null)
    {
        $botToken = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $chatId = $targetChatId ?: (config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID'));

        if (empty($botToken) || empty($chatId)) {
            return null;
        }

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

        $doPost = function ($payload) use ($url) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            $response = curl_exec($ch);
            curl_close($ch);
            return $response ? json_decode($response, true) : null;
        };

        $sendOne = function ($text, $withMarkup) use ($doPost, $chatId, $replyMarkup) {
            $payload = [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ];
            if ($withMarkup && !empty($replyMarkup)) {
                $payload['reply_markup'] = is_array($replyMarkup) ? json_encode($replyMarkup) : $replyMarkup;
            }
            $resData = $doPost($payload);
            if (is_array($resData) && ($resData['ok'] ?? false)) {
                return $resData;
            }
            if (is_array($resData) && isset($resData['description'])) {
                \Illuminate\Support\Facades\Log::warning('Telegram sendMessage rejected: ' . $resData['description']);
            }

            // Retry as clean plain text (e.g. HTML parse errors from unescaped entities)
            $plainText = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</li>'], "\n", $text));
            $plainPayload = [
                'chat_id' => $chatId,
                'text' => $plainText,
            ];
            if ($withMarkup && !empty($replyMarkup)) {
                $plainPayload['reply_markup'] = is_array($replyMarkup) ? json_encode($replyMarkup) : $replyMarkup;
            }
            return $doPost($plainPayload);
        };

        try {
            // Telegram caps sendMessage text at 4096 chars — split long messages on line boundaries.
            $chunks = [];
            if (mb_strlen($message) <= 4000) {
                $chunks[] = $message;
            } else {
                $current = '';
                foreach (preg_split("/\n/", $message) as $line) {
                    if (mb_strlen($line) > 4000) {
                        if ($current !== '') {
                            $chunks[] = $current;
                            $current = '';
                        }
                        foreach (str_split($line, 4000) as $piece) {
                            $chunks[] = $piece;
                        }
                        continue;
                    }
                    $candidate = $current === '' ? $line : $current . "\n" . $line;
                    if (mb_strlen($candidate) > 4000) {
                        $chunks[] = $current;
                        $current = $line;
                    } else {
                        $current = $candidate;
                    }
                }
                if ($current !== '') {
                    $chunks[] = $current;
                }
            }

            $firstResult = null;
            $lastIndex = count($chunks) - 1;
            foreach ($chunks as $i => $chunk) {
                $res = $sendOne($chunk, $i === $lastIndex);
                if ($i === 0) {
                    $firstResult = $res;
                }
            }
            return $firstResult;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('sendTelegramNotification error: ' . $e->getMessage());
        }

        return null;
    }
}
