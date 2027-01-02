<?php

use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Controllers\AdminControllers\AdminController;
use App\Http\Controllers\AdminControllers\AdminAuthController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\AdminControllers\AdminBlogCategoryController;
use App\Http\Controllers\AdminControllers\AdminBlogController;
use App\Http\Controllers\AdminControllers\AdminCaseStudyController;
use App\Http\Controllers\AdminControllers\AdminServiceController;
use App\Http\Controllers\AdminControllers\AdminSliderController;
use App\Http\Controllers\AdminControllers\AdminPartnerController;
use App\Http\Controllers\AdminControllers\AdminTagController;
use App\Http\Controllers\AdminControllers\AppSettingsController;
use App\Http\Controllers\AdminControllers\PageSettingsController;
use App\Http\Controllers\AdminControllers\TestimonialController;
use App\Http\Controllers\AdminControllers\AdminAttorneyController;
use App\Http\Controllers\AdminControllers\AdminDesignationController;
use App\Http\Controllers\AdminControllers\AdminFaqController;
use App\Http\Controllers\AdminControllers\DynamicPageController;
use App\Http\Controllers\AdminControllers\UserController;
use App\Http\Controllers\ClientViewControllers\ClientViewController;
use App\Http\Controllers\ClientViewControllers\ClientSecurityController;
use App\Http\Controllers\GuestViewControllers\GuestViewController;
use App\Http\Controllers\MagicLoginController;
use App\Http\Controllers\MenuSettings\MenuCategoryController;
use App\Http\Controllers\MenuSettings\MenuItemController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/setup', function (){
    if (!app()->environment('local')) { abort(404); }
    $log = [];
    $hasError = false;

    // 1. Run Migrations
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $migrateOut = trim(\Illuminate\Support\Facades\Artisan::output());
        $log[] = ['title' => 'Database Migrations', 'status' => 'success', 'details' => $migrateOut ?: 'All database tables already up to date.'];
    } catch (\Throwable $e) {
        $hasError = true;
        $log[] = ['title' => 'Database Migrations', 'status' => 'error', 'details' => $e->getMessage()];
    }

    // 2. Storage Symlink
    try {
        \Illuminate\Support\Facades\Artisan::call('storage:link');
        $log[] = ['title' => 'Storage Symlink', 'status' => 'success', 'details' => trim(\Illuminate\Support\Facades\Artisan::output()) ?: 'Storage link verified.'];
    } catch (\Throwable $e) {
        $log[] = ['title' => 'Storage Symlink', 'status' => 'warning', 'details' => $e->getMessage()];
    }

    // 3. Clear Caches & Optimize
    try {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $log[] = ['title' => 'Framework Cache Flush', 'status' => 'success', 'details' => 'Application, route, config, and compiled view caches purged.'];
    } catch (\Throwable $e) {
        $log[] = ['title' => 'Framework Cache Flush', 'status' => 'warning', 'details' => $e->getMessage()];
    }

    // 3.5 Guaranteed Direct Schema Healing
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('messages')) {
            \Illuminate\Support\Facades\Schema::table('messages', function (\Illuminate\Database\Schema\Blueprint $table) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('messages', 'message')) {
                    $table->text('message')->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('messages', 'telegram_message_id')) {
                    $table->string('telegram_message_id', 100)->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('messages', 'is_telegram_reply')) {
                    $table->boolean('is_telegram_reply')->default(false);
                }
            });
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('staff_messages')) {
            \Illuminate\Support\Facades\Schema::table('staff_messages', function (\Illuminate\Database\Schema\Blueprint $table) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'telegram_message_id')) {
                    $table->string('telegram_message_id', 100)->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'is_telegram_reply')) {
                    $table->boolean('is_telegram_reply')->default(false);
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'file')) {
                    $table->string('file', 255)->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'file_name')) {
                    $table->string('file_name', 255)->nullable();
                }
            });
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            \Illuminate\Support\Facades\Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'is_locked')) {
                    $table->boolean('is_locked')->default(false);
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'account_locked_until')) {
                    $table->timestamp('account_locked_until')->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'failed_pin_attempts')) {
                    $table->integer('failed_pin_attempts')->default(0);
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'passkey_credentials')) {
                    $table->longText('passkey_credentials')->nullable();
                }
            });
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('general_settings')) {
            \Illuminate\Support\Facades\Schema::table('general_settings', function (\Illuminate\Database\Schema\Blueprint $table) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'company_phone')) {
                    $table->string('company_phone', 100)->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'company_email')) {
                    $table->string('company_email', 150)->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'company_address')) {
                    $table->string('company_address', 255)->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'whatsapp_number')) {
                    $table->string('whatsapp_number', 100)->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'telegram_reply_enabled')) {
                    $table->boolean('telegram_reply_enabled')->default(true);
                }
            });
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('case_documents')) {
            \Illuminate\Support\Facades\Schema::table('case_documents', function (\Illuminate\Database\Schema\Blueprint $table) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('case_documents', 'client_id')) {
                    $table->unsignedBigInteger('client_id')->nullable()->after('case_id');
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('case_documents', 'document_title')) {
                    $table->string('document_title', 255)->nullable()->after('case_id');
                }
            });
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('call_sessions')) {
            \Illuminate\Support\Facades\Schema::create('call_sessions', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('call_id', 64)->unique();
                $table->unsignedBigInteger('caller_id')->index();
                $table->unsignedBigInteger('recipient_id')->index();
                $table->string('caller_name', 255)->nullable();
                $table->string('caller_avatar', 255)->nullable();
                $table->string('recipient_name', 255)->nullable();
                $table->string('recipient_avatar', 255)->nullable();
                $table->string('call_type', 20)->default('audio');
                $table->string('status', 20)->default('ringing')->index();
                $table->longText('offer')->nullable();
                $table->longText('answer')->nullable();
                $table->longText('caller_candidates')->nullable();
                $table->longText('callee_candidates')->nullable();
                $table->string('conversation_slug', 100)->nullable()->index();
                $table->string('decline_reason', 255)->nullable();
                $table->unsignedBigInteger('connected_at')->nullable();
                $table->unsignedBigInteger('ended_at')->nullable();
                $table->timestamps();
            });
        }
        $log[] = ['title' => 'Direct Schema Patch', 'status' => 'success', 'details' => 'Critical table columns guaranteed and patched.'];
    } catch (\Throwable $patchEx) {
        $log[] = ['title' => 'Direct Schema Patch', 'status' => 'warning', 'details' => $patchEx->getMessage()];
    }

    // 4. Verify Schema Columns
    $schemaChecks = [];
    try {
        $schemaChecks['general_settings.company_phone'] = \Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'company_phone') ? 'Present' : 'Missing';
        $schemaChecks['messages.telegram_message_id'] = \Illuminate\Support\Facades\Schema::hasColumn('messages', 'telegram_message_id') ? 'Present' : 'Missing';
        $schemaChecks['messages.message'] = \Illuminate\Support\Facades\Schema::hasColumn('messages', 'message') ? 'Present' : 'Missing';
        $schemaChecks['messages.text'] = \Illuminate\Support\Facades\Schema::hasColumn('messages', 'text') ? 'Present' : 'Missing';
        $schemaChecks['staff_messages.telegram_message_id'] = \Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'telegram_message_id') ? 'Present' : 'Missing';
        $schemaChecks['staff_messages.file'] = \Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'file') ? 'Present' : 'Missing';
        $schemaChecks['users.is_locked'] = \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_locked') ? 'Present' : 'Missing';
        $schemaChecks['users.pin_hash'] = \Illuminate\Support\Facades\Schema::hasColumn('users', 'pin_hash') ? 'Present' : 'Missing';
        $schemaChecks['call_sessions.table'] = \Illuminate\Support\Facades\Schema::hasTable('call_sessions') ? 'Present' : 'Missing';
    } catch (\Throwable $e) {
        $schemaChecks['error'] = $e->getMessage();
    }

    // 5. Clean up settings.json to remove bdcoder / bapric / bipric
    try {
        $settingsPath = storage_path('settings.json');
        if (file_exists($settingsPath)) {
            $settingsJson = file_get_contents($settingsPath);
            $settingsJson = str_ireplace('bdcoder', 'yourcpaexpert', $settingsJson);
            $settingsJson = str_ireplace('bapric', 'Your CPA Expert', $settingsJson);
            $settingsJson = str_ireplace('bipric', 'Your CPA Expert', $settingsJson);
            file_put_contents($settingsPath, $settingsJson);
        }
    } catch (\Throwable $settingsEx) {}

    // HTML Output UI
    $statusColor = $hasError ? '#ef4444' : '#10b981';
    $statusTitle = $hasError ? 'Setup Completed with Warnings' : 'System Setup & Migrations Completed Successfully';

    $html = "<!DOCTYPE html><html><head><title>System Setup Status</title>";
    $html .= "<meta name='viewport' content='width=device-width, initial-scale=1'>";
    $html .= "<style>body{background:#0b132b;color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;margin:0;padding:30px;}";
    $html .= ".card{max-width:720px;margin:20px auto;background:#1c2541;border-radius:12px;padding:28px;box-shadow:0 10px 25px rgba(0,0,0,0.4);border-top:4px solid {$statusColor};}";
    $html .= "h2{margin-top:0;color:#fff;} .badge{display:inline-block;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;text-transform:uppercase;}";
    $html .= ".badge-success{background:#065f46;color:#34d399;} .badge-error{background:#991b1b;color:#fca5a5;} .badge-warning{background:#92400e;color:#fcd34d;}";
    $html .= ".step{margin:16px 0;padding:14px;background:#0f172a;border-radius:8px;} pre{background:#000;color:#38bdf8;padding:10px;border-radius:6px;overflow-x:auto;font-size:12px;}";
    $html .= "a.btn{display:inline-block;margin-top:20px;padding:12px 24px;background:#f59e0b;color:#000;font-weight:700;text-decoration:none;border-radius:8px;}</style></head><body>";
    $html .= "<div class='card'>";
    $html .= "<h2>⚖️ Your CPA Expert &mdash; Environment Setup</h2>";
    $html .= "<p style='color:{$statusColor};font-weight:bold;'>{$statusTitle}</p>";

    foreach ($log as $item) {
        $badgeClass = 'badge-' . $item['status'];
        $html .= "<div class='step'>";
        $html .= "<div style='display:flex;justify-content:space-between;align-items:center;'>";
        $html .= "<strong>{$item['title']}</strong>";
        $html .= "<span class='badge {$badgeClass}'>{$item['status']}</span>";
        $html .= "</div>";
        $html .= "<pre>" . htmlspecialchars($item['details']) . "</pre>";
        $html .= "</div>";
    }

    $html .= "<div class='step'><strong>Verified Database Schema Columns:</strong><pre>" . json_encode($schemaChecks, JSON_PRETTY_PRINT) . "</pre></div>";
    $html .= "<div style='display:flex;gap:12px;flex-wrap:wrap;'>";
    $html .= "<a href='/' class='btn'>Return to Website &rarr;</a>";
    $html .= "<a href='/telegram/setup-webhook' class='btn' style='background:#38bdf8;color:#000;'>Bind Telegram Webhook &rarr;</a>";
    $html .= "<a href='/admin/dashboard' class='btn' style='background:#6366f1;color:#fff;'>Admin Dashboard &rarr;</a>";
    $html .= "</div>";
    $html .= "</div></body></html>";

    return response($html);
});

Route::get('/debug-env', function() {
    if (!app()->environment('local')) { abort(404); }
    $foundFiles = [];
    try {
        $dir = new RecursiveDirectoryIterator(base_path());
        $ite = new RecursiveIteratorIterator($dir);
        $files = new RegexIterator($ite, '/IMG_1933/i', preg_match::class === 'class' ? RegexIterator::GET_MATCH : RegexIterator::MATCH);
        foreach($files as $name => $object){
            $foundFiles[] = $name;
        }
    } catch (\Throwable $e) {
        $foundFiles = 'error: ' . $e->getMessage();
    }

    return [
        'public_path' => public_path(),
        'base_path' => base_path(),
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'unknown',
        'public_upload_exists' => file_exists(public_path('upload')) ? 'yes' : 'no',
        'public_upload_settings_files' => file_exists(public_path('upload/settings')) ? scandir(public_path('upload/settings')) : 'settings folder not found',
        'document_root_upload_exists' => isset($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/upload') ? 'yes' : 'no',
        'document_root_files' => isset($_SERVER['DOCUMENT_ROOT']) ? scandir($_SERVER['DOCUMENT_ROOT']) : 'no document root',
        'logo_setting_db' => DB::table('logo_settings')->first(),
        'found_files_search' => $foundFiles,
    ];
});

Route::get('/login', [GuestViewController::class, 'loginRedirect'])->name('login');
Route::get('/forgot-password', [GuestViewController::class, 'forgetPassword'])->name('password.request');
Route::get('/reset-password/{token}', [GuestViewController::class, 'resetPassword'])->name('password.reset');
Route::get('/track/document/{token}', [GuestViewController::class, 'trackDocument'])->name('document.track');
Route::get('register', [GuestViewController::class, 'userRegister'])->name('register');

Route::get('/', [GuestViewController::class, 'index'])->name('home');

// For contact
Route::get('/contacts', [GuestViewController::class, 'viewContactPage'])->name('view-contact-page');
Route::post('/contacts', [GuestViewController::class, 'storeContactMessage'])->name('store-contact');
// For About
Route::get('/about', [GuestViewController::class, 'viewAboutPage'])->name('view-about-page');
//for services
Route::get('/services', [GuestViewController::class, 'viewAllServicesPage'])->name('view-all-services-page');
Route::get('/service/{id}', [GuestViewController::class, 'viewSingleServicePage'])->name('view-single-service-page');
//for cases
Route::get('/cases', [GuestViewController::class, 'viewAllCasesPage'])->name('view-all-cases-page');
Route::get('/case/{id}', [GuestViewController::class, 'viewSingleCasePage'])->name('view-single-cases-page');
//for blogs
Route::get('/blogs', [GuestViewController::class, 'viewAllBlogsPage'])->name('view-all-blogs-page');
Route::get('/blog/{id}', [GuestViewController::class, 'viewSingleBlogPage'])->name('view-single-blog-page');
Route::get('blog-category/{id}', [GuestViewController::class, 'blogCategory'])->name('blog-category');
Route::get('blog-tag/{id}', [GuestViewController::class, 'blogTag'])->name('blog-tag');
Route::get('search-blog', [GuestViewController::class, 'searchBlog'])->name('search-blog');

// For Appointment
Route::post('/appointment', [GuestViewController::class, 'storeAppointment'])->name('store-appointment');
// for FAQ
Route::get('/faq', [GuestViewController::class, 'viewFaqPage'])->name('view-faq-page');

// for Team Details
Route::get('/teams', [GuestViewController::class, 'viewAllTeamsPage'])->name('view-all-teams-page');
Route::get('/attorney/{id}', [GuestViewController::class, 'viewAttorney'])->name('view-attorney');

// Dynamic Pages
Route::get('pages/{slug}', [GuestViewController::class, 'dynamicPage'])->name('pages');
// download file
// Universal WebAuthn Biometric Passkeys (Touch ID / Face ID / Windows Hello) for All Portals (Client, Staff, Admin)
Route::prefix('auth/passkey')->as('auth.passkey.')->group(function () {
    Route::post('/register-options', [\App\Http\Controllers\ClientViewControllers\ClientSecurityController::class, 'passkeyRegisterOptions'])->name('register-options');
    Route::post('/register-verify', [\App\Http\Controllers\ClientViewControllers\ClientSecurityController::class, 'passkeyRegisterVerify'])->name('register-verify');
    Route::get('/auth-options', [\App\Http\Controllers\ClientViewControllers\ClientSecurityController::class, 'passkeyAuthOptions'])->name('auth-options');
    Route::post('/auth-verify', [\App\Http\Controllers\ClientViewControllers\ClientSecurityController::class, 'passkeyAuthVerify'])->name('auth-verify');
    Route::delete('/remove/{index}', [\App\Http\Controllers\ClientViewControllers\ClientSecurityController::class, 'passkeyRemove'])->name('remove');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/download-chatting-file/{message}', [GuestViewController::class, 'downloadMessageFile'])->name('download.chatting-file');
});


Route::middleware(['auth'])->get('/dashboard', function () {
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    if (session()->has('impersonator_admin') || session()->has('impersonated_by')) {
        return redirect()->route('client.dashboard');
    }

    $roles = $user->roles->pluck('name')->map(fn($r) => strtolower($r))->toArray();

    // 1. Client role ALWAYS routes to client portal & security setup gate
    if (in_array('client', $roles) && !in_array('admin', $roles)) {
        return redirect()->route('client.dashboard');
    }

    // 2. Staff role routes to staff portal & security setup gate
    if (in_array('staff', $roles) && !in_array('admin', $roles)) {
        return redirect()->route('staff.dashboard');
    }

    // 3. Admin & Attorney route to admin dashboard
    if (in_array('admin', $roles) || in_array('attorney', $roles) || $user->id === 1) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('client.dashboard');
})->name('dashboard');

Route::get('/client', function() { return redirect()->route('client.dashboard'); });
Route::get('/client/login', function() { return redirect()->route('login'); });

Route::prefix('/client')->middleware(['auth', 'security.setup'])->as('client.')->group(function (){
    Route::get('/dashboard', [ClientViewController::class, 'dashboard'])->name('dashboard');
    // profile routes
    Route::get('/profile', [ClientViewController::class, 'profile'])->name('profile');
    Route::post('/profile', [ClientViewController::class, 'profileUpdate'])->name('profile-update');
    Route::post('/profile-info', [ClientViewController::class, 'profileInfoUpdate'])->name('profile-info');
    Route::post('/profile/preset-avatar', [ClientViewController::class, 'profilePresetAvatar'])->name('profile.preset-avatar');
    Route::post('/password-update', [UpdateUserPassword::class, 'updateAdminPassword'])->name('password-update');

    // Security & Authentication Desk (IFW EXACT REPLICA)
    Route::get('/security', [ClientSecurityController::class, 'index'])->name('security.index');
    Route::post('/security/logout-all-devices', [ClientSecurityController::class, 'logoutAllOtherDevices'])->name('security.logout-all-devices');
    Route::post('/security/toggle-2fa', [ClientSecurityController::class, 'toggle2fa'])->name('security.toggle-2fa');
    Route::post('/security/set-pin', [ClientSecurityController::class, 'setPin'])->name('security.set-pin');
    Route::post('/security/verify-pin-challenge', [ClientSecurityController::class, 'verifyPinChallenge'])->name('security.verify-pin-challenge');
    Route::get('/security-wizard', [ClientSecurityController::class, 'showSecurityWizard'])->withoutMiddleware(['security.setup'])->name('security.wizard');
    Route::post('/security-wizard', [ClientSecurityController::class, 'processSecurityWizard'])->withoutMiddleware(['security.setup'])->name('security.wizard.process');
    Route::get('/security/2fa-gate', [ClientSecurityController::class, 'show2faGate'])->withoutMiddleware(['auth', 'security.setup'])->name('security.2fa-gate');
    Route::post('/security/2fa-gate', [ClientSecurityController::class, 'verify2faGate'])->withoutMiddleware(['auth', 'security.setup'])->name('security.2fa-gate.verify');
    Route::get('/security/verify-otp', [ClientSecurityController::class, 'show2faGate'])->withoutMiddleware(['auth', 'security.setup'])->name('security.verify-otp');
    Route::post('/security/verify-otp/check', [ClientSecurityController::class, 'verifyOtp'])->withoutMiddleware(['auth', 'security.setup'])->name('security.verify-otp.check');
    Route::post('/security/verify-otp/resend', [ClientSecurityController::class, 'resendOtp'])->withoutMiddleware(['auth', 'security.setup'])->name('security.verify-otp.resend');
    Route::post('/security/lock-session', [ClientSecurityController::class, 'lockSession'])->withoutMiddleware(['auth', 'security.setup'])->name('security.lock-session');
    Route::post('/security/unlock-session', [ClientSecurityController::class, 'unlockSession'])->withoutMiddleware(['auth', 'security.setup'])->name('security.unlock-session');
    Route::get('/security/check-session', [ClientSecurityController::class, 'checkSessionState'])->withoutMiddleware(['auth', 'security.setup'])->name('security.check-session');
    Route::post('/security/biometric-unlock-session', [ClientSecurityController::class, 'biometricUnlockSession'])->withoutMiddleware(['auth', 'security.setup'])->name('security.biometric-unlock-session');
    Route::post('/security/quick-register-passkey', [ClientSecurityController::class, 'quickRegisterPasskey'])->withoutMiddleware(['auth', 'security.setup'])->name('security.quick-register-passkey');

    // WebAuthn Biometric Passkeys (Touch ID / Face ID / Windows Hello)
    Route::post('/security/passkey/register-options', [ClientSecurityController::class, 'passkeyRegisterOptions'])->withoutMiddleware(['auth', 'security.setup'])->name('security.passkey.register-options');
    Route::post('/security/passkey/register-verify', [ClientSecurityController::class, 'passkeyRegisterVerify'])->withoutMiddleware(['auth', 'security.setup'])->name('security.passkey.register-verify');
    Route::get('/security/passkey/auth-options', [ClientSecurityController::class, 'passkeyAuthOptions'])->withoutMiddleware(['auth', 'security.setup'])->name('security.passkey.auth-options');
    Route::post('/security/passkey/auth-verify', [ClientSecurityController::class, 'passkeyAuthVerify'])->withoutMiddleware(['auth', 'security.setup'])->name('security.passkey.auth-verify');
    Route::delete('/security/passkey/remove/{index}', [ClientSecurityController::class, 'passkeyRemove'])->name('security.passkey.remove');

    // Identity Verification (KYC Hub)
    Route::get('/kyc', [ClientViewController::class, 'kycHub'])->name('kyc.hub');
    Route::post('/kyc', [ClientViewController::class, 'kycSubmit'])->name('kyc.submit');

    // Case Documents Vault
    Route::get('/kyc-documents', [ClientViewController::class, 'kycIndex'])->name('kyc.index');
    Route::post('/kyc-documents/upload', [ClientViewController::class, 'kycUpload'])->name('kyc.upload');

    // Retainer & Trust Settlement Confirmation
    Route::post('/cases/{id}/confirm-settlement', [ClientViewController::class, 'confirmSettlement'])->name('cases.confirm-settlement');

    // financial relief
    Route::get('/financial-relief', [ClientViewController::class, 'createReliefRequest'])->name('financial-relief');
    Route::post('/financial-relief', [ClientViewController::class, 'storeReliefRequest']);
    
    // Live Counsel Real-Time Chat
    Route::prefix('conversation')->as('conversation.')->group(function (){
        Route::get('/', [ClientViewController::class, 'getConversation'])->name('index');
        Route::post('/store', [ClientViewController::class, 'sendChatMessage'])->name('store');
        Route::post('/send-chat/{slug?}', [ClientViewController::class, 'sendChatMessage'])->name('send-chat');
        Route::get('/poll/{slug}', [ClientViewController::class, 'pollChatMessages'])->name('poll');
        Route::post('/typing-draft/{slug}', [ClientViewController::class, 'saveTypingDraft'])->name('typing-draft');
        Route::post('/call/respond/{slug}', [ClientViewController::class, 'respondCall'])->name('call.respond');
        Route::get('/search-attorney', [ClientViewController::class, 'searchAttorney'])->name('search-attorney');
        Route::get('/start-chat/{user}', [ClientViewController::class, 'createConversation'])->name('start-chat');
        Route::get('get-conversation/{slug}', [ClientViewController::class, 'getMessage'])->name('get-conversation');
        Route::post('send-message/{slug}', [ClientViewController::class, 'sendMessage'])->name('send-message');
    });

    // client cases and vault
    Route::get('/cases', [ClientViewController::class, 'casesIndex'])->name('cases.index');
    Route::get('/cases/{id}', [ClientViewController::class, 'caseDetails'])->name('cases.details');
    Route::post('/cases/{id}/upload-document', [ClientViewController::class, 'uploadCaseDocument'])->name('cases.upload-document');
    Route::get('/documents/preview/{id}', [ClientViewController::class, 'previewDocument'])->name('documents.preview');
    Route::get('/documents/download/{id}', [ClientViewController::class, 'downloadDocument'])->name('documents.download');
    Route::post('/documents/{id}/sign-case-doc', [ClientViewController::class, 'signCaseDocument'])->name('documents.sign-case-doc');

    // client invoices
    Route::get('/invoices', [ClientViewController::class, 'invoicesIndex'])->name('invoices.index');
    Route::get('/invoices/{id}', [ClientViewController::class, 'invoiceShow'])->name('invoices.show');
    Route::get('/invoices/{id}/receipt', [ClientViewController::class, 'invoiceReceipt'])->name('invoices.receipt');
    Route::post('/invoices/{id}/submit-proof', [ClientViewController::class, 'submitPaymentProof'])->name('invoices.submit-proof');

    // client document center
    Route::get('/document-center', [ClientViewController::class, 'documentCenter'])->name('documents.index');
    Route::post('/document-center/upload', [ClientViewController::class, 'uploadClientDocument'])->name('documents.upload');
    Route::get('/document-center/{id}/print', [ClientViewController::class, 'viewDocument'])->name('documents.print');
    Route::post('/document-center/{id}/approve', [ClientViewController::class, 'approveDocument'])->name('documents.approve');
    Route::post('/document-center/{id}/sign-electronic', [ClientViewController::class, 'signDocumentElectronically'])->name('documents.sign-electronic');
    Route::post('/document-center/{id}/upload-signed', [ClientViewController::class, 'uploadSignedDocument'])->name('documents.upload-signed');
    Route::post('/document-center/{id}/reject', [ClientViewController::class, 'rejectDocument'])->name('documents.reject');
});

// Global Fallback Exit Impersonation Route (accessible regardless of session role)
Route::get('/stop-impersonation', [UserController::class, 'stopImpersonation'])->name('stop-impersonation');

// Lightweight keep-alive endpoint for external cron (Render free-tier sleep prevention)
Route::get('/ping', function () {
    return response('ok')->header('Content-Type', 'text/plain');
})->name('ping');

// Telegram Webhook Setup & Scheduled Automation Helpers
Route::get('/telegram/setup-webhook', [TelegramWebhookController::class, 'setupWebhook'])->name('telegram.setup-webhook');
Route::get('/cron/weekly-backup', function () {
    if (env('CRON_SECRET') && !hash_equals((string) env('CRON_SECRET'), (string) request('key', ''))) { abort(403); }
    $res = \App\Services\DatabaseBackupService::createAndSendBackup("📅 <b>Hostinger Scheduled/Manual Triggered Backup</b>");
    return response()->json($res);
})->name('cron.weekly-backup');
Route::get('/cron/daily-digest', function () {
    if (env('CRON_SECRET') && !hash_equals((string) env('CRON_SECRET'), (string) request('key', ''))) { abort(403); }
    \Illuminate\Support\Facades\Artisan::call('practice:daily-digest');
    return response()->json(['status' => 'Daily practice digest sent to Telegram.']);
})->name('cron.daily-digest');
Route::get('/cron/messages-unread-digest', function () {
    if (env('CRON_SECRET') && !hash_equals((string) env('CRON_SECRET'), (string) request('key', ''))) { abort(403); }
    \Illuminate\Support\Facades\Artisan::call('messages:notify-unread');
    return response()->json(['status' => 'Unread messages digest executed.', 'output' => trim(\Illuminate\Support\Facades\Artisan::output())]);
})->name('cron.messages-unread-digest');
Route::get('/cron/recruitment-reminders', function () {
    if (env('CRON_SECRET') && !hash_equals((string) env('CRON_SECRET'), (string) request('key', ''))) { abort(403); }
    \Illuminate\Support\Facades\Artisan::call('recruitment:send-reminders');
    return response()->json(['status' => 'Recruitment reminders executed.', 'output' => trim(\Illuminate\Support\Facades\Artisan::output())]);
})->name('cron.recruitment-reminders');

// Global In-App WebRTC Voice & Video Calling API (100% In-Portal, No 3rd Party Logins)
Route::middleware(['auth'])->prefix('portal/call')->as('portal.call.')->group(function () {
    Route::post('/initiate', [\App\Http\Controllers\WebRtcCallController::class, 'initiate'])->name('initiate');
    Route::get('/check', [\App\Http\Controllers\WebRtcCallController::class, 'check'])->name('check');
    Route::post('/signal', [\App\Http\Controllers\WebRtcCallController::class, 'signal'])->name('signal');
    Route::post('/respond', [\App\Http\Controllers\WebRtcCallController::class, 'respond'])->name('respond');
    Route::post('/request-call', [\App\Http\Controllers\WebRtcCallController::class, 'requestCall'])->name('request-call');
});

// Admin & Staff Authentication Portal with Rate Limiting Protection
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.submit');

// Applicant status page (token-based, no login required)
Route::get('/apply/interview/{token}', [App\Http\Controllers\ApplicantInterviewController::class, 'show'])->name('applicant.interview');
Route::post('/apply/interview/{token}', [App\Http\Controllers\ApplicantInterviewController::class, 'submit'])->name('applicant.interview.submit');
Route::get('/apply/status/{token}', [App\Http\Controllers\ApplicantStatusController::class, 'show'])->name('applicant.status');
Route::post('/apply/status/{token}/verify', [App\Http\Controllers\ApplicantStatusController::class, 'verify'])->name('applicant.verify');
Route::post('/apply/status/{token}/letters/{letterId}/sign', [App\Http\Controllers\ApplicantStatusController::class, 'signLetter'])->name('applicant.letters.sign');
Route::post('/apply/interview/{token}/draft', [App\Http\Controllers\ApplicantInterviewController::class, 'saveDraft'])->name('applicant.interview.draft');
Route::post('/apply/status/{token}/request-link', [App\Http\Controllers\ApplicantStatusController::class, 'requestNewLink'])->name('applicant.request-link');

// Magic link login (temp password fallback)
Route::get('/magic-login/{token}', [MagicLoginController::class, 'login'])->name('magic.login');

Route::group(['prefix' => 'admin', 'as'=>'admin.', 'middleware' => ['auth', 'admin']], function () {
    // dashboard route
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

    // Recruitment Hub
    Route::prefix('recruitment')->as('recruitment.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'index'])->name('index');
        Route::get('/applicants/create', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'create'])->name('applicants.create');
        Route::post('/applicants', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'store'])->name('applicants.store');
Route::get('/applicants/{id}',
[App\Http\Controllers\AdminControllers\ApplicantController::class, 'show'])->name('applicants.show');
Route::post('/applicants/{id}/upload-document',
[App\Http\Controllers\AdminControllers\ApplicantController::class, 'uploadDocument'])->name('applicants.upload-document');
        Route::get('/applicants/{id}/edit', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'edit'])->name('applicants.edit');
        Route::put('/applicants/{id}', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'update'])->name('applicants.update');
        Route::get('/decisions', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'decisions'])->name('decisions.index');
        Route::post('/applicants/{id}/send-link', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'sendLink'])->name('applicants.send-link');
        Route::post('/applicants/{id}/revoke-link', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'revokeLink'])->name('applicants.revoke-link');
        Route::post('/applicants/{id}/extend-link', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'extendLink'])->name('applicants.extend-link');
        Route::post('/applicants/{id}/decide', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'decide'])->name('applicants.decide');
        Route::post('/applicants/{id}/convert', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'convertToStaff'])->name('applicants.convert');
        Route::post('/applicants/{id}/toggle-module', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'toggleModule'])->name('applicants.toggle-module');
        Route::post('/applicants/{id}/toggle-portal', [App\Http\Controllers\AdminControllers\ApplicantController::class, 'togglePortalAccess'])->name('applicants.toggle-portal');
        Route::get('/interviews', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'index'])->name('interviews.index');
        Route::get('/interviews/create', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'create'])->name('interviews.create');
        Route::post('/interviews', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'store'])->name('interviews.store');
        Route::get('/interviews/{id}/edit', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'edit'])->name('interviews.edit');
        Route::put('/interviews/{id}', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'update'])->name('interviews.update');
        Route::delete('/interviews/{id}', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'destroy'])->name('interviews.destroy');
        Route::get('/interviews/submissions/{id}/review', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'review'])->name('interviews.review');
        Route::post('/interviews/submissions/{id}/review', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'reviewStore'])->name('interviews.review.store');
        Route::get('/interviews/analytics', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'analytics'])->name('interviews.analytics');
        // Interview Template Management
        Route::get('/interviews/templates', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'templates'])->name('interviews.templates');
        Route::get('/interviews/templates/create', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'templateCreate'])->name('interviews.templates.create');
        Route::post('/interviews/templates', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'templateStore'])->name('interviews.templates.store');
        Route::get('/interviews/templates/{id}/edit', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'templateEdit'])->name('interviews.templates.edit');
        Route::put('/interviews/templates/{id}', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'templateUpdate'])->name('interviews.templates.update');
        Route::delete('/interviews/templates/{id}', [App\Http\Controllers\AdminControllers\AdminInterviewController::class, 'templateDestroy'])->name('interviews.templates.destroy');
        Route::get('/onboarding', [App\Http\Controllers\AdminControllers\AdminOnboardingController::class, 'index'])->name('onboarding.index');
        Route::post('/onboarding/global-modules', [App\Http\Controllers\AdminControllers\AdminOnboardingController::class, 'saveGlobalModules'])->name('onboarding.save-global');
        Route::post('/onboarding/staff/{userId}/modules', [App\Http\Controllers\AdminControllers\AdminOnboardingController::class, 'updateStaffModules'])->name('onboarding.staff-modules');
        Route::post('/onboarding/{id}/modules', [App\Http\Controllers\AdminControllers\AdminOnboardingController::class, 'update'])->name('onboarding.modules');
        // Recruitment Message Hub
        Route::prefix('message-hub')->as('message-hub.')->group(function () {
            Route::get('/', [App\Http\Controllers\AdminControllers\AdminRecruitmentMessageHubController::class, 'index'])->name('index');
            Route::post('/send', [App\Http\Controllers\AdminControllers\AdminRecruitmentMessageHubController::class, 'send'])->name('send');
            Route::get('/threads/{threadId}/messages', [App\Http\Controllers\AdminControllers\AdminRecruitmentMessageHubController::class, 'threadMessages'])->name('threads.messages');
            Route::post('/threads/{threadId}/read', [App\Http\Controllers\AdminControllers\AdminRecruitmentMessageHubController::class, 'markRead'])->name('threads.read');
        });
    });
    // Admin IT & Equipment Management
    Route::prefix('it-equipment')->as('it-equipment.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminItEquipmentController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\AdminControllers\AdminItEquipmentController::class, 'store'])->name('store');
        Route::put('/{id}', [App\Http\Controllers\AdminControllers\AdminItEquipmentController::class, 'update'])->name('update');
        Route::delete('/{id}', [App\Http\Controllers\AdminControllers\AdminItEquipmentController::class, 'destroy'])->name('destroy');
        Route::post('/acknowledge/{id}', [App\Http\Controllers\AdminControllers\AdminItEquipmentController::class, 'acknowledge'])->name('acknowledge');
    });
    // Unified People Directory (Applicants + Staff)
    Route::get('/people', [App\Http\Controllers\AdminControllers\AdminPeopleController::class, 'index'])->name('people.index');
    // Work Groups & Group Chat
    Route::prefix('work-groups')->as('work-groups.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminWorkGroupController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\AdminControllers\AdminWorkGroupController::class, 'store'])->name('store');
        Route::get('/{id}', [App\Http\Controllers\AdminControllers\AdminWorkGroupController::class, 'show'])->name('show');
        Route::put('/{id}', [App\Http\Controllers\AdminControllers\AdminWorkGroupController::class, 'update'])->name('update');
        Route::delete('/{id}', [App\Http\Controllers\AdminControllers\AdminWorkGroupController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/members', [App\Http\Controllers\AdminControllers\AdminWorkGroupController::class, 'syncMembers'])->name('members');
        Route::post('/{id}/messages', [App\Http\Controllers\AdminControllers\AdminWorkGroupController::class, 'sendMessage'])->name('messages');
    });
    // Cross-Staff Time Logs Dashboard & CSV Export
    Route::get('/time-logs', [App\Http\Controllers\AdminControllers\AdminTimeLogController::class, 'index'])->name('time-logs.index');
    // Offer & Employment Letters
    Route::prefix('employment-letters')->as('employment-letters.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminEmploymentLetterController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\AdminControllers\AdminEmploymentLetterController::class, 'store'])->name('store');
        Route::post('/{id}/send', [App\Http\Controllers\AdminControllers\AdminEmploymentLetterController::class, 'send'])->name('send');
        Route::delete('/{id}', [App\Http\Controllers\AdminControllers\AdminEmploymentLetterController::class, 'destroy'])->name('destroy');
    });
    // Message Hub
    Route::prefix('message-hub')->as('message-hub.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminMessageHubController::class, 'index'])->name('index');
        Route::post('/send', [App\Http\Controllers\AdminControllers\AdminMessageHubController::class, 'send'])->name('send');
        Route::get('/threads/{id}/messages', [App\Http\Controllers\AdminControllers\AdminMessageHubController::class, 'threadMessages'])->name('threads.messages');
    });
    // profile routs
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::post('/profile', [AdminController::class, 'profileUpdate'])->name('profile-update');
    Route::post('/profile-info', [AdminController::class, 'profileInfoUpdate'])->name('profile-info');
    Route::post('/password-update', [UpdateUserPassword::class, 'updateAdminPassword'])->name('password-update');
    Route::post('/security/set-pin', [AdminController::class, 'updateSecurityPin'])->name('security.set-pin');
    Route::get('/activity-poll', [AdminController::class, 'pollGlobalAdminActivity'])->name('activity-poll');
    Route::post('/delete-account', [AdminController::class, 'adminDelete'])->name('delete-account');

    // Contact us
    Route::middleware(['permission:contact'])->group(function (){
        Route::get('/contact-us', [AdminController::class, 'getContactMessage'])->name('contact.index');
        Route::get('/contact-view/{id}', [AdminController::class, 'viewContactMessage'])->name('contact.view');
        Route::delete('/contact/{id}', [AdminController::class, 'destroyContactMessage'])->name('contact.destroy');
    });

    // Frontfield-remodel replica: direct admin user login and client impersonation routes
    Route::get('/user/login/{id}', [UserController::class, 'impersonateClient'])->name('user.login');
    Route::get('/user/login-as/{id}', [UserController::class, 'impersonateClient'])->name('user.login-as');
    Route::get('/user/client/{id}/impersonate', [UserController::class, 'impersonateClient'])->name('user.client.impersonate');
    Route::get('/user/client/login-as/{id}', [UserController::class, 'impersonateClient'])->name('user.client.login');
    Route::get('/user/client/stop-impersonation', [UserController::class, 'stopImpersonation'])->name('user.client.stop-impersonation');
    Route::get('/user/stop-impersonation', [UserController::class, 'stopImpersonation'])->name('user.stop-impersonation');

    //user, role & permission
    Route::prefix('user')->as('user.')->group(function (){
        //role
        Route::prefix('role')->as('role.')->group(function (){
            Route::get('/', [UserController::class, 'roleIndex'])->name('index');
            Route::get('/create', [UserController::class, 'roleCreate'])->name('create');
            Route::post('/', [UserController::class, 'roleStore'])->name('store');
            Route::get('/edit/{role}', [UserController::class, 'roleEdit'])->name('edit');
            Route::post('/edit/{role}', [UserController::class, 'getRolePermission']);
            Route::put('/update/{role}', [UserController::class, 'roleUpdate'])->name('update');
            Route::delete('/destroy/{role}', [UserController::class, 'roleDestroy'])->name('destroy');
        });
        //client
        Route::prefix('client')->as('client.')->group(function (){
            Route::get('/', [UserController::class, 'clientIndex'])->name('index');
            Route::post('/store', [UserController::class, 'clientStore'])->name('store');
            Route::post('/batch-action', [UserController::class, 'batchClientAction'])->name('batch-action');
            Route::post('/{id}/generate-credentials', [UserController::class, 'generateCredentials'])->name('generate-credentials');
            Route::post('/send-welcome-email', [UserController::class, 'sendCustomWelcomeEmail'])->name('send-welcome-email');
            Route::get('/{id}/impersonate', [UserController::class, 'impersonateClient'])->name('impersonate');
            Route::get('/login-as/{id}', [UserController::class, 'impersonateClient'])->name('login');
            Route::get('/stop-impersonation', [UserController::class, 'stopImpersonation'])->name('stop-impersonation');
        });

        // Frontfield-remodel replica: admin.user.login route
        Route::get('/login/{id}', [UserController::class, 'impersonateClient'])->name('login');
        Route::get('/login-as/{id}', [UserController::class, 'impersonateClient'])->name('login-as');
        Route::get('/stop-impersonation', [UserController::class, 'stopImpersonation'])->name('stop-impersonation');

        Route::get('/', [UserController::class, 'userIndex'])->name('index');
        Route::post('/save', [UserController::class, 'userIndexSave'])->name('save');
        Route::delete('/destroy/{id}', [UserController::class, 'userDestroy'])->name('destroy');
    });

    // Chating
    Route::prefix('conversation')->as('conversation.')->group(function (){
        Route::get('/', [AdminController::class, 'conversationIndex'])->name('index');
        Route::get('start-chat/{clientId}', [AdminController::class, 'startConversationWithClient'])->name('start-chat');
        Route::get('get-conversation/{slug}', [AdminController::class, 'getMessage'])->name('get-conversation');
        Route::get('poll-live/{slug}', [AdminController::class, 'pollLiveState'])->name('poll-live');
        Route::post('send-message/{slug}', [AdminController::class, 'sendMessage'])->name('send-message');
        Route::post('typing-draft/{slug}', [AdminController::class, 'saveTypingDraft'])->name('typing-draft');
        Route::post('call/initiate/{slug}', [AdminController::class, 'initiateCall'])->name('call.initiate');
        Route::post('call/respond/{slug}', [AdminController::class, 'respondCall'])->name('call.respond');
    });

    // Get Appointment
    Route::middleware(['permission:get_appointment'])->group(function (){
        Route::get('/appointments', [AdminController::class, 'getAppointment'])->name('appointment.index');
        Route::get('/appointment-view/{id}', [AdminController::class, 'viewAppointment'])->name('appointment.view');
        Route::delete('/appointment/{id}', [AdminController::class, 'destroyAppointment'])->name('appointment.destroy');
    });

    // Get Financial Relief
    Route::prefix('financial-relief')->as('financial-relief.')->group(function (){
        Route::get('/', [AdminController::class, 'getReliefRequests'])->name('index');
        Route::get('/{relief}', [AdminController::class, 'viewReliefRequest'])->name('view');
        Route::post('/{id}/approve-case', [AdminController::class, 'approveAndCreateCase'])->name('approve-case');
        Route::delete('/{relief}', [AdminController::class, 'destroyReliefRequest'])->name('destroy');
    });

    // app settings
    Route::prefix('settings')->as('settings.')->middleware(['permission:settings'])->group(function () {

        Route::get('general', [AppSettingsController::class, 'getGeneralSettings'])->name('general');
        Route::post('general', [AppSettingsController::class, 'saveGeneralSettings'])->name('general-save');

        //Top header
        Route::get('/top-header', [AppSettingsController::class, 'topHeaderIndex'])->name('topHeader.index');
        Route::post('/top-header-store', [AppSettingsController::class, 'topHeaderStore'])->name('topHeader.store');

        //footer
        Route::get('/footer', [AppSettingsController::class, 'footerIndex'])->name('footer.index');
        Route::post('/store-footer', [AppSettingsController::class, 'storeFooter'])->name('footer.store');

        // Logo Favicon
        Route::get('logo-favicon', [AppSettingsController::class, 'getLogoFaviconSettings'])->name('logo-favicon');
        Route::post('logo-favicon', [AppSettingsController::class, 'saveLogoFaviconSettings'])->name('logo-favicon-save');

        // Seo Setting
        Route::get('seo', [AppSettingsController::class, 'getSeoSettings'])->name('seo');
        Route::post('seo', [AppSettingsController::class, 'saveSeoSettings'])->name('seo-save');

        // Smtp Settings
        Route::get('smtp', [AppSettingsController::class, 'getSmtpSettings'])->name('smtp');
        Route::post('smtp', [AppSettingsController::class, 'saveSmtpSettings'])->name('smtp-save');

        // Insert Header-footer Settings
        Route::get('insert-header-footer', [AppSettingsController::class, 'getInsertHeaderFooterSettings'])->name('insert-header-footer');
        Route::post('insert-header-footer', [AppSettingsController::class, 'saveInsertHeaderFooterSettings'])->name('insert-header-footer-save');
       //social media
        Route::get('social-media', [AppSettingsController::class, 'socialMediaSettings'])->name('social-media');
        Route::post('social-media-save', [AppSettingsController::class, 'saveSocialMediaSettings'])->name('social-media-save');

        // Chatwoot & Live Support
        Route::get('chat', [AppSettingsController::class, 'getChatSettings'])->name('chat');
        Route::post('chat', [AppSettingsController::class, 'saveChatSettings'])->name('chat-save');

        // Escrow & Payment Depository
        Route::get('payment', [AppSettingsController::class, 'getPaymentSettings'])->name('payment');
        Route::post('payment', [AppSettingsController::class, 'savePaymentSettings'])->name('payment-save');

        // Admin Security & 2FA Gate PIN Settings
        Route::get('security-pin', [AdminController::class, 'securityPinView'])->name('security-pin');
        Route::post('security-pin', [AdminController::class, 'updateSecurityPin'])->name('security-pin-save');

    });

    // menu settings
    Route::prefix('settings/menu')->as('menu.')->middleware(['permission:settings'])->group(function (){
        Route::resource('/category', MenuCategoryController::class, ['only' => ['index', 'store', 'edit', 'update', 'destroy']]);
        Route::resource('/item', MenuItemController::class, ['only' => ['index', 'create', 'store']]);
    });

    //page settings
    Route::prefix('page-settings')->as('page-settings.')->middleware(['permission:page_settings'])->group(function (){
        // home page
        Route::get('/home', [PageSettingsController::class, 'homeIndex'])->name('home-page.index');
        //contact page
        Route::get('/contact-page', [PageSettingsController::class, 'contactIndex'])->name('contact-page.index');
        //about page
        Route::get('/about-page', [PageSettingsController::class, 'aboutIndex'])->name('about-page.index');
        //services page
        Route::get('/services-page', [PageSettingsController::class, 'servicesIndex'])->name('services-page.index');
        //cases page
        Route::get('/cases-page', [PageSettingsController::class, 'casesIndex'])->name('cases-page.index');
        //blogs page
        Route::get('/blogs-page', [PageSettingsController::class, 'blogsIndex'])->name('blogs-page.index');
        //teams page
        Route::get('/teams-page', [PageSettingsController::class, 'teamsIndex'])->name('teams-page.index');
        //faq page
        Route::get('/faq-page', [PageSettingsController::class, 'faqIndex'])->name('faq-page.index');
        //client dashboard page
        Route::get('/client-dashboard-page', [PageSettingsController::class, 'clientDashboardPageIndex'])->name('client-dashboard-page.index');
        // page seo
        Route::post('seo', [PageSettingsController::class, 'seoSettings'])->name('page.seo');
        //get page input fields
        Route::get('/input-fields', [PageSettingsController::class, 'inputFields'])->name('input-fields');
        //store any page without image
        Route::post('/store-page', [PageSettingsController::class, 'store'])->name('contact-page.store');
        // store page with image
        Route::post('/store-page-img', [PageSettingsController::class, 'storeWithImg'])->name('contact-page.store-img');
    });

    // For testimonial
    Route::prefix('testimonial')->as('testimonial.')->middleware(['permission:testimonial'])->group(function () {
        Route::get('/', [TestimonialController::class, 'index'])->name('index');
        Route::get('/form', [TestimonialController::class, 'form'])->name('form');
        Route::post('/store', [TestimonialController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [TestimonialController::class, 'edit'])->name('edit');
        Route::post('/update/{id}', [TestimonialController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [TestimonialController::class, 'delete'])->name('delete');
    });

    // For slider
    Route::resource('/slider',AdminSliderController::class)->middleware(['permission:slider_settings']);

    // For Service
    Route::resource('/service',AdminServiceController::class)->middleware(['permission:services']);

    // For partner
    Route::resource('/partner',AdminPartnerController::class)->middleware(['permission:partner']);

    // For designation
    Route::resource('/designation',AdminDesignationController::class)->middleware(['permission:designation']);

    // For attorney
    Route::resource('/attorney',AdminAttorneyController::class)->middleware(['permission:attorney']);

    // For Faq
    Route::resource('/faq',AdminFaqController::class)->middleware(['permission:faq']);

    // Document Templates
    Route::get('/document-templates/{id}/preview', [\App\Http\Controllers\AdminControllers\AdminDocumentTemplateController::class, 'preview'])->name('document-templates.preview');
    Route::post('/document-templates/{id}/process', [\App\Http\Controllers\AdminControllers\AdminDocumentTemplateController::class, 'processPreview'])->name('document-templates.process');
    Route::resource('/document-templates', \App\Http\Controllers\AdminControllers\AdminDocumentTemplateController::class);
    Route::get('/document-history', [\App\Http\Controllers\AdminControllers\AdminDocumentTemplateController::class, 'sentHistory'])->name('document-templates.history');

    // For Case Study
    Route::resource('/casestudy',AdminCaseStudyController::class)->middleware(['permission:case_study']);

    // For Blogs Section
    Route::prefix('blog')->as('blog.')->middleware(['permission:blog'])->group(function () {

       Route::resource('/tag',AdminTagController::class);

       Route::resource('/category',AdminBlogCategoryController::class);

       Route::resource('/weblog',AdminBlogController::class);
       Route::get('/weblog/featured/{id}',[AdminBlogController::class,'makeFeatured']);
       Route::get('/comment-settings',[AdminBlogController::class, 'commentSettingsIndex'])->name('comment-settings');
       Route::post('/comment-settings',[AdminBlogController::class, 'commentSettingsStore'])->name('comment-settings');
    });

    // For dynamic page
    Route::prefix('dynamic-page')->as('dynamic-page.')->middleware(['permission:dynamic_page'])->group(function () {
        Route::get('/page-index/{slug?}', [DynamicPageController::class, 'index'])->name('page-index');
        Route::post('/page-store/{slug?}', [DynamicPageController::class, 'store'])->name('page-store');
        Route::get('/destroy-page/{slug?}', [DynamicPageController::class, 'pageDestroy'])->name('destroy-page');
    });

    // Admin Staff Management
    Route::prefix('staff')->as('staff.')->middleware(['role:admin'])->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'create'])->name('create');
        Route::post('/store', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'edit'])->name('edit');
        Route::post('/update/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'update'])->name('update');
        Route::delete('/destroy/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'destroy'])->name('destroy');
        Route::get('/time-logs/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'timeLogs'])->name('time-logs');
        Route::get('/login-logs/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'loginLogs'])->name('login-logs');
        Route::get('/messages/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'messages'])->name('messages');
        Route::post('/messages/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'sendMessage'])->name('send-message');
        Route::get('/messages/{id}/poll', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'pollMessages'])->name('messages.poll');
        Route::post('/receipts/toggle', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'toggleMyReceipts'])->name('receipts.toggle');
        Route::post('/messages/{id}/receipts', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'toggleContactReceipts'])->name('receipts.contact');
        Route::get('/download-payment-form/{id}/{type}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'downloadPaymentForm'])->name('download-payment-form');
        Route::post('/verify-payment/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'verifyPayment'])->name('verify-payment');
        Route::post('/toggle-lock/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'toggleLock'])->name('toggle-lock');
        Route::post('/upload-document/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'uploadStaffDocument'])->name('upload-document');

        // Ledger management
        Route::get('/ledger/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'ledgerIndex'])->name('ledger.index');
        Route::post('/ledger/{id}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'ledgerStore'])->name('ledger.store');
        Route::post('/ledger/{id}/{entry}/approve', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'ledgerApprove'])->name('ledger.approve');
        Route::post('/ledger/{id}/{entry}/pay', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'ledgerPay'])->name('ledger.pay');
        Route::delete('/ledger/{id}/{entry}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'ledgerDestroy'])->name('ledger.destroy');
        Route::get('/ledger/proof/{entry}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'downloadLedgerProof'])->name('ledger.proof');

        // Task management
        Route::get('/tasks/list', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'tasksIndex'])->name('tasks.index');
        Route::post('/tasks/store', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'tasksStore'])->name('tasks.store');
        Route::post('/tasks/{task}/status', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'tasksStatus'])->name('tasks.status');
        Route::delete('/tasks/{task}', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'tasksDestroy'])->name('tasks.destroy');

        // Payouts management
        Route::get('/payouts/list', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'payoutsIndex'])->name('payouts.index');
        Route::post('/payouts/{payout}/status', [App\Http\Controllers\AdminControllers\AdminStaffController::class, 'payoutsStatus'])->name('payouts.status');
    });

    // Case Management (Admin/Attorney)
    Route::prefix('cases')->as('cases.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'create'])->name('create');
        Route::post('/store', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'edit'])->name('edit');
        Route::post('/update/{id}', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'update'])->name('update');
        Route::delete('/destroy/{id}', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/upload-document', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'uploadDocument'])->name('upload-document');
        Route::post('/{id}/generate-document', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'generateDocumentForCase'])->name('generate-document');
        Route::delete('/document/{doc_id}', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'destroyDocument'])->name('destroy-document');
        Route::get('/document/preview/{doc_id}', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'previewDocument'])->name('document.preview');
        Route::get('/document/view/{doc_id}', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'viewCustomDocument'])->name('document.view');
        Route::post('/{id}/milestones', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'addMilestone'])->name('add-milestone');
        Route::delete('/milestones/{milestone_id}', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'destroyMilestone'])->name('destroy-milestone');
    });

    // Invoice Management (Admin/Attorney)
    Route::prefix('invoices')->as('invoices.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'create'])->name('create');
        Route::post('/store', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'store'])->name('store');
        Route::get('/edit/{id}', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'edit'])->name('edit');
        Route::post('/update/{id}', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'update'])->name('update');
        Route::delete('/destroy/{id}', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/mark-paid', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'markPaid'])->name('mark-paid');
        Route::post('/{id}/send-email', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'sendEmail'])->name('send-email');
        Route::post('/{id}/approve-proof', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'approvePaymentProof'])->name('approve-proof');
        Route::post('/{id}/reject-proof', [App\Http\Controllers\AdminControllers\AdminInvoiceController::class, 'rejectPaymentProof'])->name('reject-proof');
    });

    // Document Generator
    Route::get('/document-generator', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'documentGenerator'])->name('document-generator');
    Route::post('/document-generator/generate', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'generateDocument'])->name('document-generator.generate');

    // KYC Form Configuration & Submissions (IFW Replica)
    Route::prefix('kyc')->as('kyc.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminControllers\AdminKycController::class, 'index'])->name('index');
        Route::get('/config', [App\Http\Controllers\AdminControllers\AdminKycController::class, 'index'])->name('config');
        Route::get('/submissions', [App\Http\Controllers\AdminControllers\AdminKycController::class, 'index'])->name('submissions');
        Route::post('/field/add', [App\Http\Controllers\AdminControllers\AdminKycController::class, 'addField'])->name('field.add');
        Route::post('/field/update', [App\Http\Controllers\AdminControllers\AdminKycController::class, 'updateField'])->name('field.update');
        Route::post('/field/delete/{dbName}', [App\Http\Controllers\AdminControllers\AdminKycController::class, 'deleteField'])->name('field.delete');
        Route::post('/status/{id}', [App\Http\Controllers\AdminControllers\AdminKycController::class, 'updateStatus'])->name('status');
    });

    // System Activity Logs
        // Batch Actions & Export
        Route::post('/client/batch-action', [UserController::class, 'batchClientAction'])->name('client.batch-action');
        Route::get('/activity-logs/export-csv', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'exportActivityLogsCsv'])->name('activity-logs.export');
        Route::get('/activity-logs', [App\Http\Controllers\AdminControllers\AdminCaseController::class, 'activityLogs'])->name('activity-logs');

});

// Staff Public/Auth/Dashboard Routes
Route::get('/staff/login', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'showLoginForm'])->name('staff.login');
Route::post('/staff/login', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'login'])->middleware('throttle:5,1');

Route::prefix('/staff')->middleware(['auth:sanctum', 'verified', 'role:staff', 'security.setup'])->as('staff.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'dashboard'])->name('dashboard');
    Route::post('/clock-in', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'clockIn'])->name('clock-in');
    Route::post('/clock-out', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'clockOut'])->name('clock-out');
    Route::get('/payment-method', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'paymentMethod'])->name('payment-method');
    Route::post('/payment-method', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'updatePaymentMethod']);
    Route::get('/messages', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'messages'])->name('messages');
    Route::post('/messages', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'sendMessage']);
    Route::get('/messages/poll', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'pollMessages'])->name('messages.poll');
Route::get('/messages/list', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'listMessages'])->name('messages.list');
    Route::post('/messages/receipts/toggle', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'toggleMyReceipts'])->name('messages.receipts.toggle');
    Route::post('/messages/receipts/contact', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'toggleContactReceipts'])->name('messages.receipts.contact');

    // Tasks & Operations Workflow Board
    Route::get('/tasks', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'tasksIndex'])->name('tasks.index');
    Route::post('/tasks/{task}/complete', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'tasksComplete'])->name('tasks.complete');
    Route::post('/tasks/{task}/update-stage', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'tasksUpdateStage'])->name('tasks.update-stage');

    // Financial Ledger, Payouts & Official Paystub PDF
    Route::get('/financial-ledger', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'financialLedger'])->name('financial-ledger');
    Route::post('/request-payout', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'requestPayout'])->name('request-payout');
    Route::post('/reimbursement/request', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'requestReimbursement'])->name('reimbursement.request');
    Route::get('/ledger/proof/{entry}', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'downloadLedgerProof'])->name('ledger.proof');
    Route::get('/paystub/{entry}', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'generatePaystubPdf'])->name('paystub.download');
    Route::get('/payout-stub/{payout}', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'generatePayoutPaystubPdf'])->name('payout.stub.download');
    Route::get('/current-statement', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'generateCurrentStatementPdf'])->name('current-statement.download');
    Route::get('/direct-deposit-form', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'generateDirectDepositForm'])->name('direct-deposit-form.download');
    
    // Invoices
    Route::get('/invoices', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'invoicesIndex'])->name('invoices.index');
    Route::get('/invoices/{id}', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'invoiceShow'])->name('invoices.show');

    // Staff Profile & Settings
    Route::get('/profile', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'profile'])->name('profile');
    Route::post('/profile', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'profileUpdate'])->name('profile.update');
    Route::post('/password-update', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'passwordUpdate'])->name('password.update');
    Route::post('/profile/pin', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'pinUpdate'])->name('pin.update');

    // IT & Equipment
    Route::get('/it-equipment', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'itEquipment'])->name('it-equipment');
    Route::post('/it-equipment/acknowledge', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'itEquipmentAcknowledge'])->name('it-equipment.acknowledge');
    // Staff Work Groups & Offer Letters
    Route::get('/work-groups', [App\Http\Controllers\StaffControllers\StaffWorkGroupController::class, 'index'])->name('work-groups');
Route::get('/work-groups/{id}', [App\Http\Controllers\StaffControllers\StaffWorkGroupController::class, 'show'])->name('work-groups.show');
Route::post('/work-groups/{id}/messages', [App\Http\Controllers\StaffControllers\StaffWorkGroupController::class, 'sendMessage'])->name('work-groups.messages');
Route::get('/work-groups/{id}/messages/poll', [App\Http\Controllers\StaffControllers\StaffWorkGroupController::class, 'pollMessages'])->name('work-groups.messages.poll');
    Route::get('/employment-letters', [App\Http\Controllers\StaffControllers\StaffEmploymentLetterController::class, 'index'])->name('employment-letters');

    // Staff Live Chat Extensions (Magic Keyboard & Consultations)
    Route::post('/messages/typing-draft', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'saveTypingDraft'])->name('messages.typing-draft');
    Route::post('/messages/call/respond', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'respondCall'])->name('messages.call.respond');

    // Document Center
    Route::get('/document-center', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'documentCenter'])->name('documents.index');
    Route::get('/document-center/{id}/print', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'viewDocument'])->name('documents.print');
    Route::post('/document-center/{id}/approve', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'approveDocument'])->name('documents.approve');
    Route::post('/document-center/{id}/upload-signed', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'uploadSignedDocument'])->name('documents.upload-signed');
    Route::post('/document-center/upload', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'uploadStaffDocument'])->name('documents.upload-staff');
    Route::post('/document-center/{id}/reject', [App\Http\Controllers\StaffControllers\StaffViewController::class, 'rejectDocument'])->name('documents.reject');
});

