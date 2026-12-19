<?php

namespace App\Traits;

use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Config;

trait EmailLayoutable
{
    /**
     * Compute the recurring email header variables (app name, address, phone,
     * email, logo) shared by every professional email layout.
     *
     * @return array
     */
    public static function emailHeaderVars($recipientName = 'Valued Member')
    {
        $generalSettings = \App\Models\GeneralSettings::first();
        $appName = $generalSettings && $generalSettings->site_name ? $generalSettings->site_name : Config::get('app.name', 'Your CPA Expert');

        $details = static::companyDetails();
        $companyAddress = $details['address'];
        $companyPhone = $details['phone'];
        $companyEmail = $details['email'];

        $logoSettings = \App\Models\LogoSettings::first();
        $logoPath = $logoSettings ? $logoSettings->logo : null;
        if (!$logoPath || (!str_starts_with($logoPath, 'http') && !file_exists(public_path($logoPath)))) {
            if (file_exists(public_path('upload/settings/logo.png'))) {
                $logoPath = '/upload/settings/logo.png';
            } elseif (file_exists(public_path('upload/settings/1731322171New_Project-removebg-preview.png'))) {
                $logoPath = '/upload/settings/1731322171New_Project-removebg-preview.png';
            }
        }
        $companyLogoUrl = null;
        if ($logoPath) {
            if (str_starts_with($logoPath, 'http')) {
                $companyLogoUrl = $logoPath;
            } else {
                $companyLogoUrl = rtrim(env('APP_URL', 'https://yourcpaexpert.com'), '/') . '/' . ltrim($logoPath, '/');
            }
        }

        $companyLogoHtml = '';
        if ($companyLogoUrl) {
            $companyLogoHtml = '<img class="logo-img" src="' . e($companyLogoUrl) . '" alt="' . e($appName) . '" style="max-height: 50px; width: auto; object-fit: contain;"><br>';
        }

        return compact('appName', 'companyAddress', 'companyPhone', 'companyEmail', 'companyLogoHtml', 'recipientName');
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
        return \App\Models\GeneralSettings::companyDetails();
    }

    /**
     * Render the professional email layout around an already-formatted HTML body.
     *
     * @return string
     */
    public static function renderEmailLayout($subject, $bodyHtml, $recipientName = 'Valued Member')
    {
        $vars = static::emailHeaderVars($recipientName);
        $vars['subject'] = $subject;
        $vars['body'] = $bodyHtml;
        return View::make('emails.layouts.base', $vars)->render();
    }
}
