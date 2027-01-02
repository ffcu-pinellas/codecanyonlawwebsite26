<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Attorney;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Contact;
use App\Models\DynamicPage;
use App\Models\FooterSettings;
use App\Models\GeneralSettings;
use App\Models\ReliefRequest;
use App\Models\HeaderFooterSettings;
use App\Models\HeaderSettings;
use App\Models\LogoSettings;
use App\Models\MenuCategory;
use App\Models\SEOSettings;
use App\Models\SocialMediaSettings;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Mail;
use App\Traits\EmailLayoutable;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests, EmailLayoutable;

    public function __construct()
    {
        // 1. Load basic settings (less likely to fail but wrapped just in case)
        $headerSetting = null; $logoFavicon = null; $categories = []; $popular_post = []; 
        $featured_post = []; $menus = []; $headerMenu = null; $social_media = []; 
        $contactMassage = []; $appointmentMassage = []; $generalSetting = null; 
        $seoSetting = null; $footerData = null; $systemPages = []; $insertHeaderFooter = null;
        $newReliefRequestCount = 0;

        try { $headerSetting = HeaderSettings::first(); } catch (\Throwable $th) {}
        try {
            $logoFavicon = LogoSettings::first();
            if (!$logoFavicon) {
                $logoFavicon = new LogoSettings();
            }
            if (empty($logoFavicon->logo) || (!str_starts_with($logoFavicon->logo, 'http') && !file_exists(public_path($logoFavicon->logo)))) {
                if (file_exists(public_path('upload/settings/logo.png'))) {
                    $logoFavicon->logo = '/upload/settings/logo.png';
                } elseif (file_exists(public_path('upload/settings/1731322171New_Project-removebg-preview.png'))) {
                    $logoFavicon->logo = '/upload/settings/1731322171New_Project-removebg-preview.png';
                }
            }
            if (empty($logoFavicon->favicon) || (!str_starts_with($logoFavicon->favicon, 'http') && !file_exists(public_path($logoFavicon->favicon)))) {
                if (file_exists(public_path('upload/settings/1632769376favicon.png'))) {
                    $logoFavicon->favicon = '/upload/settings/1632769376favicon.png';
                } elseif (file_exists(public_path('upload/settings/1631508115dna3emDAC.png'))) {
                    $logoFavicon->favicon = '/upload/settings/1631508115dna3emDAC.png';
                }
            }
        } catch (\Throwable $th) {}
        try { $categories = BlogCategory::all(); } catch (\Throwable $th) {}
        try { $popular_post = Blog::where('is_popular', true)->take(config('page.footer.column3_popular_post_title_number'))->get(); } catch (\Throwable $th) {}
        try { $featured_post = Blog::where('is_featured', true)->take(config('page.footer.column2_recent_post_number'))->get(); } catch (\Throwable $th) {}
        try { $menus = MenuCategory::all(); } catch (\Throwable $th) {}
        try { $headerMenu = $menus->count() > 0 ? $this->headerMenueView($menus[0]) : null; } catch (\Throwable $th) {}
        try { $social_media = SocialMediaSettings::all(); } catch (\Throwable $th) {}
        try { $contactMassage = Contact::where('status', 1)->get(); } catch (\Throwable $th) {}
        try { $appointmentMassage = Appointment::where('status', 1)->get(); } catch (\Throwable $th) {}
        try { $generalSetting = GeneralSettings::first(); } catch (\Throwable $th) {}
        try { $seoSetting = SEOSettings::first(); } catch (\Throwable $th) {}
        try { $footerData = FooterSettings::first(); } catch (\Throwable $th) {}
        try { $systemPages = DynamicPage::orderBy('id', 'desc')->get(); } catch (\Throwable $th) {}
        try { $insertHeaderFooter = HeaderFooterSettings::first(); } catch (\Throwable $th) {}
        try { $newReliefRequestCount = \App\Models\ClientCase::where('status', 'pending')->count(); } catch (\Throwable $th) {}
        $pendingCasesCount = $newReliefRequestCount;

        // 2. share variables with all views
        View::share('headerSetting', $headerSetting);
        View::share('logoFavicon', $logoFavicon);
        View::share('popular_post', $popular_post);
        View::share('featured_post', $featured_post);
        View::share('categories', $categories);
        View::share('headerMenu', $headerMenu);
        View::share('social_media', $social_media);
        View::share('contactMassage', $contactMassage);
        View::share('appointmentMassage', $appointmentMassage);
        View::share('generalSetting', $generalSetting);
        View::share('seoSetting', $seoSetting);
        View::share('footerData', $footerData);
        View::share('systemPages', $systemPages);
        View::share('insertHeaderFooter', $insertHeaderFooter);
        View::share('newReliefRequestCount', $newReliefRequestCount);
        View::share('pendingCasesCount', $pendingCasesCount);
    }


    public function backWithError($message)
    {
        $notification = [
            'message' => $message,
            'alert-type' => 'error'
        ];
        return back()->with($notification);
    }


    public function backWithSuccess($message)
    {
        $notification = [
            'message' => $message,
            'alert-type' => 'success'
        ];
        return back()->with($notification);
    }

    public function backWithWarning($message)
    {
        $notification = [
            'message' => $message,
            'alert-type' => 'warning'
        ];
        return back()->with($notification);
    }

    protected function sendSlackNotification($message)
    {
        $webhookUrl = env('SLACK_WEBHOOK_URL');
        if (empty($webhookUrl)) {
            return;
        }

        try {
            $ch = curl_init($webhookUrl);
            $payload = json_encode(['text' => $message]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_exec($ch);
            curl_close($ch);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }

    protected function getHtmlEmailWrapper($subject, $bodyText, $recipientName = 'Valued Member')
    {
        $vars = $this->emailHeaderVars($recipientName);
        extract($vars);

        // Format body text beautifully
        $lines = explode("\n", $bodyText);
        $formattedBody = '<p style="font-size: 16px; font-weight: 600; color: #1e3c72; margin-top: 0; margin-bottom: 20px;">Dear ' . e($recipientName) . ',</p>';
        $inTable = false;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                if ($inTable) {
                    $formattedBody .= '</table>';
                    $inTable = false;
                }
                $formattedBody .= '<div style="height: 10px;"></div>';
                continue;
            }

            // Match dynamic key-value separator (e.g. "Label: value" or "**Label**: value")
            if (preg_match('/^\*?\*?([^*:]+)\*?\*?\s*:\s*(.+)$/', $line, $matches)) {
                $key = trim($matches[1]);
                $val = trim($matches[2]);

                if (!$inTable) {
                    $formattedBody .= '<table cellpadding="0" cellspacing="0" width="100%" style="margin: 15px 0; border: 1px solid #e2e8f0; border-collapse: separate; border-spacing: 0; border-radius: 6px; overflow: hidden; background-color: #fafbfc;">';
                    $inTable = true;
                }

                $formattedBody .= '<tr>'
                    . '<td style="padding: 10px 15px; width: 35%; font-weight: 600; color: #2d3748; border-bottom: 1px solid #edf2f7; font-size: 14px; background-color: #edf2f7;">' . e($key) . '</td>'
                    . '<td style="padding: 10px 15px; color: #4a5568; border-bottom: 1px solid #edf2f7; font-size: 14px;">' . e($val) . '</td>'
                    . '</tr>';
            } else {
                if ($inTable) {
                    $formattedBody .= '</table>';
                    $inTable = false;
                }
                $formattedBody .= '<p style="margin: 10px 0; font-size: 15px; color: #4a5568; line-height: 1.6;">' . e($line) . '</p>';
            }
        }

        if ($inTable) {
            $formattedBody .= '</table>';
        }

        $formattedBody .= '<p style="margin-top: 25px; margin-bottom: 0; font-size: 15px; color: #718096;">Best Regards,<br><strong style="color: #1e3c72;">' . e($appName) . ' Team</strong></p>';

        return [
            'subject'        => $subject,
            'recipientName'  => $recipientName,
            'appName'        => $appName,
            'companyAddress' => $companyAddress,
            'companyPhone'   => $companyPhone,
            'companyEmail'   => $companyEmail,
            'companyLogoHtml'=> $companyLogoHtml,
            'body'           => $formattedBody,
        ];
    }

    protected function sendEmailNotification($to, $subject, $body, $attachmentPath = null, $attachmentName = null, $trackingToken = null)
    {
        try {
            $user = \App\Models\User::where('email', $to)->first();
            $recipientName = $user ? $user->name : 'Valued Member';

            $wrapper = $this->getHtmlEmailWrapper($subject, $body, $recipientName);
            $htmlContent = view('emails.layouts.base', $wrapper)->render();
            if ($trackingToken) {
                $trackingUrl = route('document.track', $trackingToken);
                $htmlContent = str_replace('</body>', '<img src="' . $trackingUrl . '" width="1" height="1" style="display:none;" /></body>', $htmlContent);
            }

            Mail::html($htmlContent, function ($message) use ($to, $subject, $attachmentPath, $attachmentName) {
                $message->to($to)->subject($subject);
                if ($attachmentPath && file_exists($attachmentPath)) {
                    $options = [];
                    if ($attachmentName) {
                        $options['as'] = $attachmentName;
                        $options['mime'] = 'application/pdf';
                    }
                    $message->attach($attachmentPath, $options);
                }
            });
        } catch (\Throwable $e) {
            // Silent fallback if email servers are not configured
        }
    }

    protected function notifyAdminOfDocumentAction($documentLog, $action, $recipientNotes = null, $extraDetails = null)
    {
        try {
            // Fetch admin user
            $admin = \App\Models\User::role('admin')->first() ?: \App\Models\User::first();
            $adminEmail = $admin ? $admin->email : 'admin@yourcpaexpert.com';
            $companySettings = \App\Models\GeneralSettings::first();
            $companyName = $companySettings && $companySettings->site_name ? $companySettings->site_name : config('app.name', 'Your CPA Expert');

            $isStaffUpload = $documentLog->template_key === 'staff_upload';
            $actor = $isStaffUpload ? $documentLog->staff : ($documentLog->client ?: $documentLog->staff);
            $actorName = $actor ? $actor->name : 'Valued Member';
            $actorEmail = $actor ? $actor->email : $documentLog->recipient_email;

            $fileInfo = '';
            if (!empty($documentLog->pdf_path) && \Illuminate\Support\Facades\File::exists(public_path($documentLog->pdf_path))) {
                $size = round(\Illuminate\Support\Facades\File::size(public_path($documentLog->pdf_path)) / 1024, 1);
                $fileInfo = "\nFile: " . basename($documentLog->pdf_path) . " (" . $size . " KB)\nLink: " . asset($documentLog->pdf_path);
            }

            $details = $extraDetails ? "\nUpload Details:\n" . $extraDetails : '';

            // Formulate subject and body for email
            $subject = "Document Notice: " . $actorName . " has " . strtoupper($action) . " '" . $documentLog->template_title . "'";

            $body = "Hello Administrator,\n\n"
                . "A recipient has performed an action on a generated document:\n\n"
                . "Document Title: " . $documentLog->template_title . "\n"
                . "Uploaded/Sent By: " . $actorName . " (" . $actorEmail . ")\n"
                . "Action Performed: " . strtoupper($action) . "\n"
                . $details . $fileInfo . "\n";

            if ($recipientNotes) {
                $body .= "Notes / Comments: " . $recipientNotes . "\n";
            }

            $historyUrl = route('admin.document-templates.history');
            $body .= "\nYou can view the full tracking logs and document details in the Admin Portal here:\n"
                . $historyUrl . "\n\n"
                . "Best regards,\n"
                . "Operations System\n"
                . $companyName;

            // Send Email to Admin
            $this->sendEmailNotification($adminEmail, $subject, $body, null, null, null);
            \Log::info('Document upload notification email sent', ['to' => $adminEmail, 'doc' => $documentLog->id]);

            // Send Telegram Notification to Admin
            $telegramMsg = "🔔 *Document Update Notice*\n\n"
                . "*Document:* " . $documentLog->template_title . " (" . $documentLog->template_key . ")\n"
                . "*Uploaded/Sent By:* " . $actorName . " (" . $actorEmail . ")\n"
                . "*Action:* " . strtoupper($action) . "\n";

            if ($recipientNotes) {
                $telegramMsg .= "*Notes:* " . $recipientNotes . "\n";
            }

            if ($extraDetails) {
                $telegramMsg .= "*Details:*\n" . $extraDetails . "\n";
            }

            if ($fileInfo) {
                $telegramMsg .= "*" . trim($fileInfo) . "*\n";
            }

            $telegramMsg .= "\n🔗 *View Details:* [Document History](" . $historyUrl . ")";

            \App\Models\GeneralSettings::sendTelegramNotification($telegramMsg);
        } catch (\Throwable $e) {
            \Log::error('Document notification failed', ['error' => $e->getMessage()]);
        }
    }

    public function headerMenueView($headerMenu)
    {
        $row1 = [];
        if ($headerMenu) {
            foreach ($headerMenu->menus()->where('parent_id', null)->orderBy('position', 'ASC')->get() as $menu) {
                $row2 = [];
                if ($menu->childs->count()) {
                    foreach ($menu->childs()->orderBy('position', 'ASC')->get() as $menuItem1) {
                        $row3 = [];
                        if ($menuItem1->childs->count() > 0) {
                            foreach ($menuItem1->childs()->orderBy('position', 'ASC')->get() as $menuItem2) {
                                $row4 = [];
                                if ($menuItem2->childs->count() > 0) {
                                    foreach ($menuItem2->childs()->orderBy('position', 'ASC')->get() as $menuItem3) {
                                        if (!$menuItem3) continue;
                                        $row4[] = '<a class="dropdown-item" href="' . ($menuItem3->href ?? '#') . '" title="' . ($menuItem3->title ?? '') . '" target="' . ($menuItem3->target ?? '_self') . '" ' . ($menuItem3->childs->count() > 0 ? 'data-toggle="dropdown"' : '') . ' aria-haspopup="true" aria-expanded="false">' . __($menuItem3->text ?? '') . ' </a>';
                                    }
                                }

                                if ($menuItem2) {
                                    $row3[] = '<div class="dropdown"><a class="' . ($menuItem2->childs->count() > 0 ? 'dropdown-toggle' : '') . ' dropdown-item" href="' . ($menuItem2->childs->count() > 0 ? 'javascript:void(0)' : ($menuItem2->href ?? '#')) . '" target="' . ($menuItem2->target ?? '_self') . '" title="' . ($menuItem2->title ?? '') . '" ' . ($menuItem2->childs->count() > 0 ? 'data-toggle="dropdown"' : '') . ' aria-haspopup="true" aria-expanded="false">' . __($menuItem2->text ?? '') . '</a>' . implode(" ", $row4) . '</div>';
                                }
                            }
                        }
                        if ($menuItem1) {
                            $row2[] = '<a class="dropdown-item  ' . ($menuItem1->childs->count() > 0 ? 'dropdown-toggle' : '') . '" href="' . ($menuItem1->childs->count() > 0 ? 'javascript:void(0)' : url($menuItem1->href ?? '#')) . '" target="' . ($menuItem1->target ?? '_self') . '" title="' . ($menuItem1->title ?? '') . '" ' . ($menuItem1->childs->count() > 0 ? 'data-toggle="dropdown"' : '') . ' aria-haspopup="true" aria-expanded="false">' . __($menuItem1->text ?? '') . '</a>' . implode(" ", $row3);
                        }
                    }
                }

                if ($menu) {
                    $row1[] = '<li class="nav-item ' . ($menu->childs->count() > 0 ? 'dropdown' : '') . '">
                                                <a href="' . ($menu->childs->count() > 0 ? 'javascript:void(0)' : ($menu->href ?? '#')) . '" class="nav-link ' . ($menu->childs->count() > 0 ? 'dropdown-toggle' : '') . '" target="' . ($menu->target ?? '_self') . '" title="' . ($menu->title ?? '') . '" ' . ($menu->childs->count() > 0 ? 'data-toggle="dropdown"' : '') . ' aria-haspopup="true" aria-expanded="false">' . __($menu->text ?? '') . '</a>' . '<div class="dropdown-menu">'.implode("", $row2).'</div>' . '</li>';
                }
            }
        }
        $output = '<ul class="navbar-nav ml-xl-auto">' . implode(" ", $row1) . '</ul>';
        return $output;
    }
}
