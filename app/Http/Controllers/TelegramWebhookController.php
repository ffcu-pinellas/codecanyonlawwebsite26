<?php

namespace App\Http\Controllers;

use App\Services\TelegramApprovalService;
use App\Services\DatabaseBackupService;
use App\Models\GeneralSettings;
use App\Models\User;
use App\Models\ClientCase;
use App\Models\Invoice;
use App\Models\StaffDetail;
use App\Models\StaffTimeLog;
use App\Models\StaffPayoutRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\StaffMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\Appointment;
use App\Models\PageSectionSettings;
use App\Models\ClientKycDocument;
use App\Models\StaffTask;
use App\Models\ActivityLog;

class TelegramWebhookController extends Controller
{
    /**
     * Setup Telegram Webhook URL
     */
    public function setupWebhook(Request $request)
    {
        $botToken = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        if (empty($botToken)) {
            return response()->json(['error' => 'TELEGRAM_BOT_TOKEN is not configured.'], 400);
        }

        $webhookUrl = $request->getSchemeAndHttpHost() . '/api/telegram/webhook';
        if (str_starts_with($webhookUrl, 'http://')) {
            $webhookUrl = 'https://' . substr($webhookUrl, 7);
        }

        $telegramApi = "https://api.telegram.org/bot{$botToken}/setWebhook?url=" . urlencode($webhookUrl);
        $res = @file_get_contents($telegramApi);

        // Fetch live webhook info
        $infoApi = "https://api.telegram.org/bot{$botToken}/getWebhookInfo";
        $infoRes = @file_get_contents($infoApi);

        return response()->json([
            'setup_status' => json_decode($res, true),
            'webhook_info' => json_decode($infoRes, true),
            'bound_url' => $webhookUrl,
        ]);
    }

    /**
     * Handle incoming webhook updates from Telegram
     */
    public function handleWebhook(Request $request)
    {
        try {
            $adminChatId = (string)(config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID'));
            $data = $request->all();

            // 1. Handle Interactive Callback Queries (Button Taps)
            if (isset($data['callback_query'])) {
                $cq = $data['callback_query'];
                $fromId = (string)($cq['from']['id'] ?? '');

                // Security check: only authorized admin (fail-closed when TELEGRAM_CHAT_ID is unset)
                if (!$adminChatId) {
                    Log::warning('Telegram webhook ignored: TELEGRAM_CHAT_ID not configured in environment.');
                    return response()->json(['status' => 'ignored']);
                }
                if ($adminChatId) {
                    $normAdmin = ltrim($adminChatId, '-100');
                    $normFrom = ltrim($fromId, '-100');
                    $isAuth = ($fromId === $adminChatId) || ($normFrom === $normAdmin);
                    if (!$isAuth) {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Unauthorized access.');
                        return response()->json(['status' => 'ignored']);
                    }
                }

                $callbackData = $cq['data'] ?? '';
                $messageId = $cq['message']['message_id'] ?? null;
                $chatId = $cq['message']['chat']['id'] ?? $adminChatId;
                $originalText = $cq['message']['text'] ?? '';

                // Route callback
                if (str_starts_with($callbackData, 'appr_inv:')) {
                    $invId = substr($callbackData, 9);
                    $res = TelegramApprovalService::approveInvoiceProof($invId, 'Telegram Admin');
                    $this->answerCallbackQuery($cq['id'], $res['message']);
                    if ($res['success']) {
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n✅ <b>STATUS: APPROVED & RECEIPT DISPATCHED</b> by Admin at " . now()->format('Y-m-d H:i:s'));
                    }
                } elseif (str_starts_with($callbackData, 'rejc_inv:')) {
                    $invId = substr($callbackData, 9);
                    $res = TelegramApprovalService::rejectInvoiceProof($invId, 'Declined by Admin via Telegram', 'Telegram Admin');
                    $this->answerCallbackQuery($cq['id'], $res['message']);
                    if ($res['success']) {
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n❌ <b>STATUS: REJECTED</b> by Admin at " . now()->format('Y-m-d H:i:s'));
                    }
                } elseif (str_starts_with($callbackData, 'appr_pay:')) {
                    $payId = substr($callbackData, 9);
                    $res = TelegramApprovalService::approveStaffPayout($payId, 'Telegram Admin');
                    $this->answerCallbackQuery($cq['id'], $res['message']);
                    if ($res['success']) {
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n✅ <b>STATUS: PAYOUT APPROVED & PAID</b> by Admin at " . now()->format('Y-m-d H:i:s'));
                    }
                } elseif (str_starts_with($callbackData, 'rejc_pay:')) {
                    $payId = substr($callbackData, 9);
                    $res = TelegramApprovalService::rejectStaffPayout($payId, 'Payout declined by Admin', 'Telegram Admin');
                    $this->answerCallbackQuery($cq['id'], $res['message']);
                    if ($res['success']) {
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n❌ <b>STATUS: PAYOUT DECLINED</b> by Admin at " . now()->format('Y-m-d H:i:s'));
                    }
                } elseif (str_starts_with($callbackData, 'appr_tsk:')) {
                    $taskId = substr($callbackData, 9);
                    $res = TelegramApprovalService::approveStaffTask($taskId, 'Telegram Admin');
                    $this->answerCallbackQuery($cq['id'], $res['message']);
                    if ($res['success']) {
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n✅ <b>TASK APPROVED & MARKED COMPLETED</b> at " . now()->format('Y-m-d H:i:s'));
                    }
                } elseif (str_starts_with($callbackData, 'rejc_tsk:')) {
                    $taskId = substr($callbackData, 9);
                    $res = TelegramApprovalService::rejectStaffTask($taskId, 'Returned by management for revision.', 'Telegram Admin');
                    $this->answerCallbackQuery($cq['id'], $res['message']);
                    if ($res['success']) {
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n⚠️ <b>TASK RETURNED FOR REVISIONS</b> at " . now()->format('Y-m-d H:i:s'));
                    }
                } elseif (str_starts_with($callbackData, 'unlock_usr:')) {
                    $userId = substr($callbackData, 11);
                    $res = TelegramApprovalService::unlockUser($userId);
                    $this->answerCallbackQuery($cq['id'], strip_tags($res['message']));
                    if ($res['success']) {
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n🔓 <b>STATUS: SECURITY LOCKS CLEARED</b> by Admin at " . now()->format('Y-m-d H:i:s'));
                    }
                } elseif (str_starts_with($callbackData, 'pwd_usr:')) {
                    $userId = substr($callbackData, 8);
                    $res = app(\App\Http\Controllers\AdminControllers\UserController::class)->generateCredentials($userId);
                    $this->answerCallbackQuery($cq['id'], "New credentials generated & emailed!");
                    $this->editMessageText($chatId, $messageId, $originalText . "\n\n🔑 <b>STATUS: NEW TEMP CREDENTIALS DISPATCHED</b> at " . now()->format('Y-m-d H:i:s'));
                } elseif (str_starts_with($callbackData, 'user_info:')) {
                    $userId = substr($callbackData, 10);
                    $user = User::with('clientCases')->find($userId);
                    if ($user) {
                        $this->answerCallbackQuery($cq['id'], "Profile: {$user->name}");
                        $casesCount = $user->clientCases ? $user->clientCases->count() : 0;
                        $phone = $user->phone ?: 'N/A';
                        $pinState = $user->pin_hash ? 'Configured' : 'Pending';
                        $lockState = ($user->failed_pin_attempts ?? 0) >= 5 ? '🔒 LOCKED' : '✅ Active';
                        
                        $profileMsg = "👤 <b>Client Dossier: " . htmlspecialchars($user->name) . "</b>\n"
                                    . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                                    . "🆔 <b>Ref ID:</b> #CLI-" . sprintf('%05d', $user->id) . "\n"
                                    . "📧 <b>Email:</b> {$user->email}\n"
                                    . "📞 <b>Phone:</b> {$phone}\n"
                                    . "🛡️ <b>Security Status:</b> {$lockState} (PIN: {$pinState})\n"
                                    . "💼 <b>Active Cases:</b> {$casesCount}\n"
                                    . "📅 <b>Client Since:</b> " . ($user->created_at ? $user->created_at->format('M d, Y') : 'N/A') . "\n";
                        
                        $userKeyboard = [
                            'inline_keyboard' => [
                                [
                                    ['text' => '🔓 Unlock / Clear PIN', 'callback_data' => "unlock_usr:{$user->id}"],
                                    ['text' => '🔑 Reset Temp Credentials', 'callback_data' => "pwd_usr:{$user->id}"],
                                ]
                            ]
                        ];
                        GeneralSettings::sendTelegramNotification($profileMsg, $userKeyboard);
                    } else {
                        $this->answerCallbackQuery($cq['id'], 'User record not found.');
                    }
                } elseif (str_starts_with($callbackData, 'setfield:')) {
                    $field = substr($callbackData, 9);
                    $labels = $this->settingFieldLabels();
                    if (!isset($labels[$field])) {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Unknown setting.');
                    } else {
                        $this->answerCallbackQuery($cq['id'], '✏️ Type the new value as your reply.');
                        $this->startFlow($chatId, 'setfield', ['value'], ['field' => $field]);
                        $hint = ($field === 'hours') ? "\nUse | between two lines, e.g. <code>Monday – Friday: 9am – 6pm | Saturday: By Appointment</code>" : '';
                        GeneralSettings::sendTelegramNotification("✏️ <b>Set " . $labels[$field]['label'] . "</b>\nCurrent: <code>" . htmlspecialchars($this->currentSettingValue($field)) . "</code>{$hint}\n\n👉 Reply with the new value (or /cancel to stop):", null, $chatId);
                    }
                } elseif (str_starts_with($callbackData, 'cstat:')) {
                    $cparts = explode(':', $callbackData);
                    $caseId = $cparts[1] ?? 0;
                    $newStatus = $cparts[2] ?? '';
                    $allowed = ['pending', 'active', 'suspended', 'resolved'];
                    $case = ClientCase::find($caseId);
                    if ($case && in_array($newStatus, $allowed, true)) {
                        $case->update(['status' => $newStatus]);
                        try { ActivityLog::log('Case Status Updated (Telegram)', 'Case ' . $case->case_number . ' -> ' . strtoupper($newStatus)); } catch (\Throwable $e) {}
                        $this->answerCallbackQuery($cq['id'], '✅ Case ' . $case->case_number . ' → ' . ucfirst($newStatus));
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n✅ <b>STATUS SET TO " . strtoupper($newStatus) . "</b> via Telegram at " . now()->format('Y-m-d H:i:s'));
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Could not update case status.');
                    }
                } elseif (str_starts_with($callbackData, 'invpaid:')) {
                    $inv = Invoice::find(substr($callbackData, 8));
                    if ($inv) {
                        $inv->update(['status' => 'paid', 'payment_submitted_at' => now()]);
                        try { ActivityLog::log('Invoice Marked Paid (Telegram)', 'Invoice ' . $inv->invoice_number . ' marked paid.'); } catch (\Throwable $e) {}
                        $this->answerCallbackQuery($cq['id'], '✅ Invoice marked PAID.');
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n✅ <b>STATUS: PAID</b> marked via Telegram at " . now()->format('Y-m-d H:i:s'));
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Invoice not found.');
                    }
                } elseif (str_starts_with($callbackData, 'invmail:')) {
                    $inv = Invoice::with('client')->find(substr($callbackData, 8));
                    if ($inv && $inv->client) {
                        $sent = $this->sendInvoiceEmail($inv);
                        $this->answerCallbackQuery($cq['id'], $sent ? '📧 Invoice emailed to client.' : '⚠️ Email failed — check SMTP settings.');
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Invoice/client not found.');
                    }
                } elseif (str_starts_with($callbackData, 'caseinfo:')) {
                    $this->answerCallbackQuery($cq['id'], '💼 Loading case card…');
                    $this->sendCaseCard(substr($callbackData, 9), $chatId);
                } elseif (str_starts_with($callbackData, 'casedocs:')) {
                    $caseId = substr($callbackData, 9);
                    $this->answerCallbackQuery($cq['id'], '📄 Loading documents…');
                    try {
                        $docs = \App\Models\CaseDocument::where('case_id', $caseId)->orderBy('id', 'desc')->take(8)->get();
                        if ($docs->isEmpty()) {
                            GeneralSettings::sendTelegramNotification("📄 <b>No documents on this case yet.</b>\nAdd one from the admin portal → Cases → Documents.", null, $chatId);
                        } else {
                            $docMsg = "📄 <b>Case Documents</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                            foreach ($docs as $doc) {
                                $sign = !empty($doc->requires_signature) ? ($doc->is_signed ? '✍️ Signed' : '⏳ Awaiting signature') : '—';
                                $docMsg .= "• <b>" . htmlspecialchars($doc->document_title ?: 'Document') . "</b> [{$sign}]\n";
                            }
                            GeneralSettings::sendTelegramNotification($docMsg, null, $chatId);
                        }
                    } catch (\Throwable $e) {
                        GeneralSettings::sendTelegramNotification("⚠️ Documents error: " . $e->getMessage(), null, $chatId);
                    }
                } elseif (str_starts_with($callbackData, 'prompt_reply:')) {
                    $parts = explode(':', $callbackData);
                    $replyType = $parts[1] ?? 'client';
                    $targetId = $parts[2] ?? 0;

                    $this->answerCallbackQuery($cq['id'], 'Reply prompt opened below:');

                    $promptText = ($replyType === 'client')
                        ? "💬 <b>Replying to Client Conversation #{$targetId}</b>\n\nType your reply below and send:"
                        : "💬 <b>Replying to Staff User #{$targetId}</b>\n\nType your reply below and send:";

                    $this->sendForceReplyMessage($chatId, $promptText, $messageId);
                }

                return response()->json(['status' => 'ok']);
            }

            // 2. Handle Text Messages & Two-Way Replies
            if (isset($data['message'])) {
                $msg = $data['message'];
                $fromId = (string)($msg['from']['id'] ?? '');
                $chatId = $msg['chat']['id'] ?? null;

                if (!$adminChatId) {
                    Log::warning('Telegram webhook ignored: TELEGRAM_CHAT_ID not configured in environment.');
                    return response()->json(['status' => 'ignored']);
                }

                if ($adminChatId) {
                    $normAdmin = ltrim($adminChatId, '-100');
                    $normFrom = ltrim($fromId, '-100');
                    $normChat = ltrim((string)$chatId, '-100');
                    $isAuth = ($fromId === $adminChatId) 
                           || ((string)$chatId === $adminChatId)
                           || ($normFrom === $normAdmin)
                           || ($normChat === $normAdmin);

                    if (!$isAuth) {
                        Log::warning("Telegram webhook ignored unauthorized: fromId={$fromId}, chatId={$chatId}, adminChatId={$adminChatId}");
                        return response()->json(['status' => 'ignored']);
                    }
                }

                $text = trim($msg['text'] ?? '');
                $replyTo = $msg['reply_to_message'] ?? null;

                // Reply-based guided flows: admin answers the bot's question
                if (!empty($text) && !str_starts_with($text, '/') && $this->advanceFlow($chatId, $text)) {
                    return response()->json(['status' => 'ok']);
                }

                // Check if this is a direct Telegram reply to an alert
                if ($replyTo && !empty($text) && !str_starts_with($text, '/')) {
                    $replyResult = $this->handleDirectReply($replyTo, $text, $msg['message_id'] ?? null);
                    if ($replyResult) {
                        GeneralSettings::sendTelegramNotification("✅ " . $replyResult, null, $chatId);
                        return response()->json(['status' => 'ok']);
                    }
                }

                // Command router
                if (str_starts_with($text, '/')) {
                    $this->handleCommand($text, $chatId);
                }
                return response()->json(['status' => 'ok']);
            }

            return response()->json(['status' => 'ignored']);
        } catch (\Throwable $e) {
            Log::error('Telegram webhook error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 200);
        }
    }

    /**
     * Handle direct replies to messages
     */
    private function handleDirectReply($replyToMessage, $replyText, $telegramMessageId)
    {
        $parentText = $replyToMessage['text'] ?? '';
        $parentMsgId = $replyToMessage['message_id'] ?? null;

        // 0. Prompt Reply header detection
        if (preg_match('/Replying to Client Conversation #([0-9]+)/i', $parentText, $m)) {
            $convoId = $m[1];
            $res = TelegramApprovalService::sendClientReplyFromTelegram($convoId, $replyText, $telegramMessageId);
            return $res['message'];
        }
        if (preg_match('/Replying to Staff User #([0-9]+)/i', $parentText, $m)) {
            $staffId = $m[1];
            $res = TelegramApprovalService::sendStaffReplyFromTelegram($staffId, $replyText, $telegramMessageId);
            return $res['message'];
        }

        // 1. Direct message ID lookup in database
        if ($parentMsgId) {
            try {
                $matchedClientMsg = Message::where('telegram_message_id', $parentMsgId)->first();
                if ($matchedClientMsg && $matchedClientMsg->conversation_id) {
                    $res = TelegramApprovalService::sendClientReplyFromTelegram($matchedClientMsg->conversation_id, $replyText, $telegramMessageId);
                    return $res['message'];
                }
                $matchedStaffMsg = StaffMessage::where('telegram_message_id', $parentMsgId)->first();
                if ($matchedStaffMsg && $matchedStaffMsg->staff_user_id) {
                    $res = TelegramApprovalService::sendStaffReplyFromTelegram($matchedStaffMsg->staff_user_id, $replyText, $telegramMessageId);
                    return $res['message'];
                }
            } catch (\Throwable $e) {}
        }

        // 2. Regex fallback for conversation ID or client Ref
        if (preg_match('/(?:Conversation #|Convo ID:\s*|Convo ID:\s*#)([A-Za-z0-9\-]+)/i', $parentText, $m)) {
            $convoSlugOrId = $m[1];
            $conversation = is_numeric($convoSlugOrId) 
                ? Conversation::find($convoSlugOrId) 
                : Conversation::where('slug', $convoSlugOrId)->first();

            if ($conversation) {
                $res = TelegramApprovalService::sendClientReplyFromTelegram($conversation->id, $replyText, $telegramMessageId);
                return $res['message'];
            }
        } elseif (preg_match('/CLI-0*([0-9]+)/i', $parentText, $m)) {
            $clientId = $m[1];
            $conversation = Conversation::whereHas('user', function($q) use ($clientId) {
                $q->where('users.id', $clientId);
            })->first();

            if ($conversation) {
                $res = TelegramApprovalService::sendClientReplyFromTelegram($conversation->id, $replyText, $telegramMessageId);
                return $res['message'];
            }
        }

        // 3. Regex fallback for staff message
        if (preg_match('/(?:Staff ID:\s*STF-[A-Za-z0-9]+|Staff User #([0-9]+)|#([0-9]+))/i', $parentText, $m)) {
            $staffUserId = $m[1] ?: ($m[2] ?? null);
            if ($staffUserId) {
                $res = TelegramApprovalService::sendStaffReplyFromTelegram($staffUserId, $replyText, $telegramMessageId);
                return $res['message'];
            }
        }

        // 4. Default: post to most recent active conversation
        try {
            $latestConvo = Conversation::orderBy('updated_at', 'desc')->first();
            if ($latestConvo) {
                $res = TelegramApprovalService::sendClientReplyFromTelegram($latestConvo->id, $replyText, $telegramMessageId);
                return $res['message'];
            }
        } catch (\Throwable $e) {}

        return null;
    }

    /**
     * Handle slash commands
     */
    private function handleCommand($text, $targetChatId = null)
    {
        try {
            $parts = explode(' ', $text, 3);
            $command = strtolower(trim($parts[0]));
            if (str_contains($command, '@')) {
                $command = explode('@', $command)[0];
            }

            switch ($command) {
                case '/start':
                case '/help':
                    $helpMsg = "⚖️ <b>Your CPA Expert (CPA &amp; Law Firm) — Telegram Command Center</b>\n"
                             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                             . "📊 <b>OVERVIEW</b>\n"
                             . "<b>/status</b> — Live practice overview (cases, proofs, payouts, staff)\n"
                             . "<b>/pending</b> — Payment proofs &amp; payouts awaiting approval (1-tap buttons)\n"
                             . "<b>/tasks</b> — Staff tasks awaiting review (1-tap approve/revise)\n"
                             . "<b>/appointments</b> — Latest Quick Assessment consultation requests\n"
                             . "<b>/kyc</b> — Client identity (KYC) documents\n"
                             . "<b>/activity</b> — Recent admin activity log\n\n"
                             . "💼 <b>CASES</b>\n"
                             . "<b>/cases</b> — Latest cases\n"
                             . "<b>/case &lt;id or CS-number&gt;</b> — Case card with 1-tap status buttons\n"
                             . "   <i>Ex:</i> <code>/case CS-123456</code>\n"
                             . "<b>/casestatus &lt;ref&gt; &lt;pending|active|suspended|resolved&gt;</b> — Set case status\n"
                             . "   <i>Or just type</i> <code>/casestatus</code> <i>and answer the bot's questions</i>\n"
                             . "<b>/addcase</b> — Guided wizard: client → title → details → attorney (type <code>skip</code> anytime)\n\n"
                             . "💵 <b>INVOICES &amp; MONEY</b>\n"
                             . "<b>/invoices</b> — Unpaid invoice summary\n"
                             . "<b>/invoice &lt;id or INV-number&gt;</b> — Invoice card with Mark Paid / Email Client buttons\n"
                             . "<b>/newinvoice</b> — Guided wizard: client → case → amount → details → due date\n"
                             . "<b>/markpaid &lt;ref&gt;</b> — Mark an invoice paid\n"
                             . "<b>/sendinvoice &lt;ref&gt;</b> — Email the invoice statement to the client\n"
                             . "<b>/payouts</b> — Staff payout requests (1-tap approve/reject)\n"
                             . "<b>/staffbalance &lt;id/email&gt;</b> — Staff wage ledger &amp; claimable balance\n\n"
                             . "👤 <b>CLIENTS, STAFF &amp; SECURITY</b>\n"
                             . "<b>/user &lt;id/email&gt;</b> — Client card + unlock / reset-credentials buttons\n"
                             . "<b>/find &lt;name, email or phone&gt;</b> — Search clients, cases &amp; invoices\n"
                             . "<b>/updateuser &lt;id/email&gt; &lt;name|phone|email|address&gt; &lt;value&gt;</b> — Edit a field (omit value = bot asks)\n"
                             . "<b>/unlock &lt;id/email&gt;</b> — Clear PIN lockout &amp; restore access\n"
                             . "<b>/setpin &lt;id/email&gt; &lt;4-digit&gt;</b> — Set a user's Security PIN\n"
                             . "<b>/setpin &lt;4-digit&gt;</b> — Set Admin/Staff gate PIN for all practitioners\n"
                             . "<b>/staff</b> or <b>/clocked</b> — Who is clocked in right now\n"
                             . "<b>/addtask</b> — Guided wizard: staff → title → due date\n"
                             . "<b>/approvetask &lt;id&gt;</b> • <b>/rejecttask &lt;id&gt; [notes]</b> — Task review actions\n"
                             . "<b>/approvepayout &lt;id&gt;</b> • <b>/rejectpayout &lt;id&gt;</b> — Payout actions\n\n"
                             . "💬 <b>CHAT — without opening the portal</b>\n"
                             . "<b>/reply &lt;conversation_id&gt; &lt;text&gt;</b> — Reply into a client chat thread\n"
                             . "<b>/startchat &lt;id/email&gt;</b> — Bot asks, you type the message (guided)\n"
                             . "<b>/broadcast &lt;text&gt;</b> — Practice announcement to the admin chat\n"
                             . "💡 <i>Tip:</i> REPLY directly to any bot alert message and your text goes straight to that client/staff thread.\n\n"
                             . "⚙️ <b>SETTINGS — tap-to-edit, no portal needed</b>\n"
                             . "<b>/settings</b> — Current contact info with tap-to-edit buttons\n"
                             . "<b>/setsetting &lt;address|phone|email|whatsapp|hours|sitename|tagline&gt; &lt;value&gt;</b>\n"
                             . "<b>/setaddress &lt;text&gt;</b> • <b>/setphone &lt;text&gt;</b> • <b>/setemail &lt;text&gt;</b> • <b>/sethours &lt;text&gt;</b>\n"
                             . "   <i>Hours tip:</i> use | between two lines, e.g. <code>Monday–Friday: 9–6 | Saturday: By Appointment</code>\n"
                             . "<i>↳ Changes apply instantly to the website contact page, header &amp; footer.</i>\n\n"
                             . "🛡️ <b>SYSTEM</b>\n"
                             . "<b>/backup</b> — Encrypted database backup (.sql.gz) sent to this chat\n"
                             . "<b>/cancel</b> — Stop any guided wizard\n"
                             . "<b>/help</b> — This manual\n\n"
                             . "💡 <b>Guided wizards:</b> commands like /addcase and /newinvoice ask questions one by one — just type your answer as a normal message. Type <code>skip</code> to skip optional steps, <code>/cancel</code> to stop. Flows expire after 30 minutes.";
                    GeneralSettings::sendTelegramNotification($helpMsg, null, $targetChatId);
                    break;

                case '/status':
                    try {
                        $activeCases = 0; try { $activeCases = ClientCase::whereIn('status', ['pending', 'active', 'in_progress', '1'])->count(); } catch (\Throwable $e) {}
                        $pendingInvoices = 0; try { $pendingInvoices = Invoice::where('status', 'pending_proof')->count(); } catch (\Throwable $e) {}
                        $pendingPayouts = 0; try { $pendingPayouts = StaffPayoutRequest::where('status', 'pending')->count(); } catch (\Throwable $e) {}
                        $clockedInStaff = 0; try { $clockedInStaff = StaffTimeLog::whereNull('clocked_out_at')->count(); } catch (\Throwable $e) {}
                        $totalClientMsgs = 0; try { $totalClientMsgs = Message::count(); } catch (\Throwable $e) {}

                        $statusMsg = "📊 <b>Live Practice Operations Status</b>\n"
                                   . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                                   . "💼 <b>Active Cases:</b> {$activeCases}\n"
                                   . "⚠️ <b>Pending Invoice Proofs:</b> {$pendingInvoices}\n"
                                   . "💳 <b>Pending Staff Payouts:</b> {$pendingPayouts}\n"
                                   . "⏱️ <b>Staff Currently Clocked In:</b> {$clockedInStaff}\n"
                                   . "💬 <b>Total Client Messages:</b> {$totalClientMsgs}\n"
                                   . "📅 <b>Server Time:</b> " . now()->format('Y-m-d H:i:s');
                        GeneralSettings::sendTelegramNotification($statusMsg, null, $targetChatId);
                    } catch (\Throwable $e) {
                        Log::error('Telegram /status error: ' . $e->getMessage());
                        GeneralSettings::sendTelegramNotification("⚠️ Status error: " . $e->getMessage(), null, $targetChatId);
                    }
                    break;

                case '/pending':
                    $proofs = collect();
                    try {
                        $proofs = Invoice::where('status', 'pending_proof')->orderBy('id', 'desc')->take(5)->get();
                    } catch (\Throwable $e) {}

                    $payouts = collect();
                    try {
                        $payouts = StaffPayoutRequest::where('status', 'pending')->orderBy('id', 'desc')->take(5)->get();
                    } catch (\Throwable $e) {}

                    if ($proofs->isEmpty() && $payouts->isEmpty()) {
                        GeneralSettings::sendTelegramNotification("✅ <b>No pending actions!</b> All invoice proofs and payouts are processed.", null, $targetChatId);
                        return;
                    }

                    foreach ($proofs as $inv) {
                        $clientName = $inv->client ? $inv->client->name : 'Client';
                        $msg = "💳 <b>Pending Payment Proof: Invoice #" . htmlspecialchars($inv->invoice_number) . "</b>\n"
                             . "👤 <b>Client:</b> " . htmlspecialchars($clientName) . "\n"
                             . "💰 <b>Amount:</b> $" . number_format($inv->amount, 2) . "\n"
                             . "🏦 <b>Method:</b> " . ucfirst($inv->payment_method ?? 'Offline') . "\n";

                        $keyboard = [
                            'inline_keyboard' => [
                                [
                                    ['text' => '✅ Approve Payment', 'callback_data' => "appr_inv:{$inv->id}"],
                                    ['text' => '❌ Reject Proof', 'callback_data' => "rejc_inv:{$inv->id}"],
                                ]
                            ]
                        ];
                        GeneralSettings::sendTelegramNotification($msg, $keyboard, $targetChatId);
                    }

                    foreach ($payouts as $pay) {
                        $staffName = $pay->user ? $pay->user->name : 'Staff';
                        $msg = "💵 <b>Pending Staff Payout Request</b>\n"
                             . "👤 <b>Staff:</b> " . htmlspecialchars($staffName) . "\n"
                             . "💰 <b>Amount:</b> $" . number_format($pay->amount, 2) . "\n"
                             . "🏦 <b>Method:</b> " . ucfirst($pay->payment_method ?? 'Depository') . "\n";

                        $keyboard = [
                            'inline_keyboard' => [
                                [
                                    ['text' => '✅ Approve Payout', 'callback_data' => "appr_pay:{$pay->id}"],
                                    ['text' => '❌ Reject', 'callback_data' => "rejc_pay:{$pay->id}"],
                                ]
                            ]
                        ];
                        GeneralSettings::sendTelegramNotification($msg, $keyboard, $targetChatId);
                    }
                    break;

                case '/user':
                    $target = trim($parts[1] ?? '');
                    if (empty($target)) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/user &lt;id_or_email&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $user = is_numeric($target) ? User::find($target) : User::where('email', $target)->first();
                    if (!$user) {
                        GeneralSettings::sendTelegramNotification("❌ User not found for '{$target}'.", null, $targetChatId);
                        return;
                    }
                    $roles = implode(', ', $user->roles->pluck('name')->toArray());
                    $casesCount = $user->clientCases ? $user->clientCases->count() : 0;
                    $phone = $user->phone ?: 'N/A';
                    $pinState = $user->pin_hash ? 'Configured' : 'Pending';
                    $lockState = ($user->is_locked || ($user->account_locked_until && $user->account_locked_until > now())) ? '🔒 LOCKED' : '✅ Active';

                    $userMsg = "👤 <b>User Card: " . htmlspecialchars($user->name) . "</b>\n"
                             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                             . "🆔 <b>ID:</b> #{$user->id} (#CLI-" . sprintf('%05d', $user->id) . ")\n"
                             . "📧 <b>Email:</b> " . htmlspecialchars($user->email) . "\n"
                             . "📞 <b>Phone:</b> " . htmlspecialchars($phone) . "\n"
                             . "🏷️ <b>Roles:</b> " . htmlspecialchars($roles) . "\n"
                             . "💼 <b>Active Cases:</b> {$casesCount}\n"
                             . "🛡️ <b>Security:</b> {$lockState} (PIN: {$pinState})\n";

                    $keyboard = [
                        'inline_keyboard' => [
                            [
                                ['text' => '🔓 Unlock / Clear PIN', 'callback_data' => "unlock_usr:{$user->id}"],
                                ['text' => '🔑 Reset Temp Credentials', 'callback_data' => "pwd_usr:{$user->id}"],
                            ]
                        ]
                    ];
                    GeneralSettings::sendTelegramNotification($userMsg, $keyboard, $targetChatId);
                    break;

                case '/unlock':
                    $target = trim($parts[1] ?? '');
                    if (empty($target)) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/unlock &lt;id_or_email&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $res = TelegramApprovalService::unlockUser($target);
                    GeneralSettings::sendTelegramNotification($res['message'], null, $targetChatId);
                    break;

                case '/setpin':
                    $target = trim($parts[1] ?? '');
                    $newPin = trim($parts[2] ?? '');
                    if (empty($target) || empty($newPin)) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/setpin &lt;id_or_email&gt; &lt;4-digit-pin&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $res = TelegramApprovalService::setUserPin($target, $newPin);
                    GeneralSettings::sendTelegramNotification($res['message'], null, $targetChatId);
                    break;

                case '/cases':
                    try {
                        $cases = ClientCase::with('client')->orderBy('id', 'desc')->take(6)->get();
                        if ($cases->isEmpty()) {
                            GeneralSettings::sendTelegramNotification("💼 No cases found in practice system.", null, $targetChatId);
                            return;
                        }
                        $msg = "💼 <b>Recent Legal & CPA Cases</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                        foreach ($cases as $c) {
                            $cName = $c->client ? $c->client->name : 'N/A';
                            $cTitle = $c->title ?: 'CPA Representation Case';
                            $cStatus = ucfirst($c->status ?? 'Active');
                            $cNum = $c->case_number ?: ('#' . $c->id);
                            $msg .= "• <b>" . htmlspecialchars($cNum) . "</b>: " . htmlspecialchars($cName) . "\n  └ <i>" . htmlspecialchars($cTitle) . "</i> [" . htmlspecialchars($cStatus) . "]\n";
                        }
                        GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                    } catch (\Throwable $e) {
                        Log::error('Telegram /cases error: ' . $e->getMessage());
                        GeneralSettings::sendTelegramNotification("⚠️ Cases error: " . $e->getMessage(), null, $targetChatId);
                    }
                    break;

                case '/staff':
                    $activeLogs = StaffTimeLog::with('user')->whereNull('clocked_out_at')->get();
                    $msg = "👔 <b>Staff Attendance Status</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    if ($activeLogs->isEmpty()) {
                        $msg .= "Currently no staff members clocked in.\n";
                    } else {
                        $msg .= "<b>🟢 Currently Clocked In (" . $activeLogs->count() . "):</b>\n";
                        foreach ($activeLogs as $l) {
                            $sName = $l->user ? $l->user->name : 'Staff';
                            $elapsed = round(now()->diffInMinutes($l->clocked_in_at));
                            $msg .= "• <b>" . htmlspecialchars($sName) . "</b> (In: " . $l->clocked_in_at->format('H:i') . ", {$elapsed} mins)\n";
                        }
                    }
                    GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                    break;

                case '/invoices':
                    $unpaid = Invoice::where('status', '!=', 'paid')->take(6)->get();
                    $msg = "💵 <b>Invoice Ledger Summary</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    if ($unpaid->isEmpty()) {
                        $msg .= "All client invoices are paid up to date!\n";
                    } else {
                        $msg .= "<b>⚠️ Unpaid / Pending Invoices:</b>\n";
                        foreach ($unpaid as $inv) {
                            $msg .= "• <b>#" . htmlspecialchars($inv->invoice_number) . "</b>: $" . number_format($inv->amount, 2) . " (" . ucfirst($inv->status) . ")\n";
                        }
                    }
                    GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                    break;

                case '/reply':
                    $targetId = trim($parts[1] ?? '');
                    $replyText = trim($parts[2] ?? '');
                    if (!$targetId || !$replyText) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/reply &lt;convo_id_or_user_id&gt; &lt;your reply text&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $conversation = Conversation::find($targetId);
                    if ($conversation) {
                        $res = TelegramApprovalService::sendClientReplyFromTelegram($conversation->id, $replyText);
                        GeneralSettings::sendTelegramNotification("✅ " . $res['message'], null, $targetChatId);
                    } else {
                        $res = TelegramApprovalService::sendStaffReplyFromTelegram($targetId, $replyText);
                        GeneralSettings::sendTelegramNotification("✅ " . $res['message'], null, $targetChatId);
                    }
                    break;

                case '/backup':
                    GeneralSettings::sendTelegramNotification("⏳ Generating full database backup... Please wait.", null, $targetChatId);
                    $res = DatabaseBackupService::createAndSendBackup();
                    if (!$res['success']) {
                        GeneralSettings::sendTelegramNotification("❌ " . $res['message'], null, $targetChatId);
                    }
                    break;

                case '/pin':
                case '/setpin':
                    $arg1 = trim($parts[1] ?? '');
                    $arg2 = trim($parts[2] ?? '');

                    if (strtolower($arg1) === 'all' && preg_match('/^[0-9]{4}$/', $arg2)) {
                        // /setpin all <4-digit-pin> (Sets PIN for every account in the system)
                        $allUsers = User::all();
                        foreach ($allUsers as $u) {
                            $u->pin_hash = \Illuminate\Support\Facades\Hash::make($arg2);
                            $u->two_factor_enabled = 1;
                            $u->otp_code = null;
                            $u->otp_expires_at = null;
                            if (isset($u->failed_pin_attempts)) {
                                $u->failed_pin_attempts = 0;
                            }
                            $u->save();
                        }

                        $msg = "✅ <b>Global Security PIN Configured!</b>\n"
                             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                             . "👥 <b>Accounts Updated:</b> " . count($allUsers) . " (Admins, Staff & Clients)\n"
                             . "🔒 <b>Universal PIN:</b> <code>{$arg2}</code>\n"
                             . "🛡️ <b>2FA Security Gate:</b> Active & Synchronized\n\n"
                             . "All users (Admin, Staff, Client) can now immediately log in with PIN <code>{$arg2}</code>.";
                        GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                        break;
                    }

                    if (!empty($arg2) && preg_match('/^[0-9]{4}$/', $arg2)) {
                        // /setpin <user_id_or_email> <4-digit-pin>
                        $targetUser = is_numeric($arg1) ? User::find($arg1) : User::where('email', $arg1)->first();
                        if ($targetUser) {
                            $targetUser->pin_hash = \Illuminate\Support\Facades\Hash::make($arg2);
                            $targetUser->two_factor_enabled = 1;
                            $targetUser->otp_code = null;
                            $targetUser->otp_expires_at = null;
                            if (isset($targetUser->failed_pin_attempts)) {
                                $targetUser->failed_pin_attempts = 0;
                            }
                            $targetUser->save();

                            $msg = "✅ <b>Security PIN Configured!</b>\n"
                                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                                 . "👤 <b>User:</b> " . htmlspecialchars($targetUser->name) . " ({$targetUser->email})\n"
                                 . "🔒 <b>New PIN:</b> <code>{$arg2}</code>\n"
                                 . "🛡️ <b>2FA Gate:</b> Active (Security Gate unlocked)\n\n"
                                 . "User can now authenticate immediately with this 4-digit PIN.";
                            GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                            break;
                        }
                    }

                    if (preg_match('/^[0-9]{4}$/', $arg1)) {
                        // /setpin <4-digit-pin> (Sets PIN for all admin/attorney/staff practitioner accounts)
                        $adminAndStaffUsers = User::whereHas('roles', function($q) { $q->whereIn('name', ['admin', 'attorney', 'staff']); })
                            ->orWhere('id', 1)
                            ->orWhere('email', 'like', '%admin%')
                            ->orWhere('name', 'like', '%Allen%')
                            ->orWhere('name', 'like', '%Gerald%')
                            ->orWhere('email', 'like', '%yourcpaexpert%')
                            ->get();

                        if ($adminAndStaffUsers->isNotEmpty()) {
                            $updatedNames = [];
                            foreach ($adminAndStaffUsers as $adminUser) {
                                $adminUser->pin_hash = \Illuminate\Support\Facades\Hash::make($arg1);
                                $adminUser->two_factor_enabled = 1;
                                $adminUser->otp_code = null;
                                $adminUser->otp_expires_at = null;
                                if (isset($adminUser->failed_pin_attempts)) {
                                    $adminUser->failed_pin_attempts = 0;
                                }
                                $adminUser->save();
                                $updatedNames[] = htmlspecialchars($adminUser->name) . " ({$adminUser->email})";
                            }

                            $msg = "✅ <b>Admin & Staff 2FA Security PIN Updated!</b>\n"
                                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                                 . "👤 <b>Updated:</b> " . implode(', ', $updatedNames) . "\n"
                                 . "🔒 <b>New PIN:</b> <code>{$arg1}</code>\n"
                                 . "🛡️ <b>2FA Security Gate:</b> Active & Persistent\n\n"
                                 . "You can now enter this 4-digit PIN to unlock sessions and authenticate across all portals immediately.";
                            GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                        } else {
                            GeneralSettings::sendTelegramNotification("⚠️ No admin or staff accounts found in database to update.", null, $targetChatId);
                        }
                        break;
                    }

                    GeneralSettings::sendTelegramNotification("⚠️ <b>Invalid PIN:</b> Please provide a 4-digit numeric code.\n\n<b>Usage:</b>\n• <code>/setpin 1234</code> (Sets PIN for all Admin & Staff)\n• <code>/setpin all 1234</code> (Sets universal PIN for everyone including clients)\n• <code>/setpin &lt;id/email&gt; 1234</code> (Sets PIN for specific user)", null, $targetChatId);
                    break;

                case '/tasks':
                    $tasks = \App\Models\StaffTask::with('user')->whereIn('status', ['review', 'pending'])->orderBy('id', 'desc')->take(6)->get();
                    if ($tasks->isEmpty()) {
                        GeneralSettings::sendTelegramNotification("📋 <b>No tasks awaiting review.</b> All operational tasks are processed.", null, $targetChatId);
                        return;
                    }
                    foreach ($tasks as $tsk) {
                        $sName = $tsk->user ? $tsk->user->name : 'Staff';
                        $tTitle = htmlspecialchars($tsk->title);
                        $tStatus = strtoupper($tsk->status);
                        $tskMsg = "📋 <b>Task #{$tsk->id}: {$tTitle}</b>\n"
                                . "👤 <b>Assigned:</b> {$sName}\n"
                                . "📌 <b>Status:</b> {$tStatus}\n"
                                . "📅 <b>Due Date:</b> " . ($tsk->due_date ? date('M d, Y', strtotime($tsk->due_date)) : 'N/A') . "\n";
                        $kb = [
                            'inline_keyboard' => [
                                [
                                    ['text' => '✅ Approve Task', 'callback_data' => "appr_tsk:{$tsk->id}"],
                                    ['text' => '⚠️ Revise / Reject', 'callback_data' => "rejc_tsk:{$tsk->id}"],
                                ]
                            ]
                        ];
                        GeneralSettings::sendTelegramNotification($tskMsg, $kb, $targetChatId);
                    }
                    break;

                case '/approvetask':
                    $tId = trim($parts[1] ?? '');
                    if (!$tId) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/approvetask &lt;task_id&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $res = TelegramApprovalService::approveStaffTask($tId, 'Telegram Admin');
                    GeneralSettings::sendTelegramNotification(($res['success'] ? '✅ ' : '⚠️ ') . $res['message'], null, $targetChatId);
                    break;

                case '/rejecttask':
                    $tId = trim($parts[1] ?? '');
                    $notes = trim($parts[2] ?? 'Task returned for quality revisions.');
                    if (!$tId) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/rejecttask &lt;task_id&gt; [notes]</code>", null, $targetChatId);
                        return;
                    }
                    $res = TelegramApprovalService::rejectStaffTask($tId, $notes, 'Telegram Admin');
                    GeneralSettings::sendTelegramNotification(($res['success'] ? '✅ ' : '⚠️ ') . $res['message'], null, $targetChatId);
                    break;

                case '/payouts':
                    $payouts = StaffPayoutRequest::with('user')->where('status', 'pending')->orderBy('id', 'desc')->take(6)->get();
                    if ($payouts->isEmpty()) {
                        GeneralSettings::sendTelegramNotification("💳 <b>No pending staff payout requests.</b>", null, $targetChatId);
                        return;
                    }
                    foreach ($payouts as $pay) {
                        $staffName = $pay->user ? $pay->user->name : 'Staff';
                        $pMsg = "💳 <b>Staff Payout Request #{$pay->id}</b>\n"
                              . "👤 <b>Staff:</b> " . htmlspecialchars($staffName) . "\n"
                              . "💰 <b>Amount:</b> $" . number_format($pay->amount, 2) . "\n"
                              . "🏦 <b>Method:</b> " . ucfirst($pay->payment_method ?? 'Depository') . "\n";
                        $kb = [
                            'inline_keyboard' => [
                                [
                                    ['text' => '✅ Approve Payout', 'callback_data' => "appr_pay:{$pay->id}"],
                                    ['text' => '❌ Reject', 'callback_data' => "rejc_pay:{$pay->id}"],
                                ]
                            ]
                        ];
                        GeneralSettings::sendTelegramNotification($pMsg, $kb, $targetChatId);
                    }
                    break;

                case '/approvepayout':
                    $pId = trim($parts[1] ?? '');
                    if (!$pId) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/approvepayout &lt;payout_id&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $res = TelegramApprovalService::approveStaffPayout($pId, 'Telegram Admin');
                    GeneralSettings::sendTelegramNotification(($res['success'] ? '✅ ' : '⚠️ ') . $res['message'], null, $targetChatId);
                    break;

                case '/rejectpayout':
                    $pId = trim($parts[1] ?? '');
                    if (!$pId) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/rejectpayout &lt;payout_id&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $res = TelegramApprovalService::rejectStaffPayout($pId, 'Declined by Admin via Telegram.', 'Telegram Admin');
                    GeneralSettings::sendTelegramNotification(($res['success'] ? '✅ ' : '⚠️ ') . $res['message'], null, $targetChatId);
                    break;

                case '/clocked':
                    $activeLogs = StaffTimeLog::with('user')->whereNull('clocked_out_at')->get();
                    $msg = "⏱️ <b>Active Staff Shifts</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    if ($activeLogs->isEmpty()) {
                        $msg .= "Currently no staff members clocked in.\n";
                    } else {
                        $msg .= "<b>🟢 Clocked In (" . $activeLogs->count() . "):</b>\n";
                        foreach ($activeLogs as $l) {
                            $sName = $l->user ? $l->user->name : 'Staff';
                            $elapsed = round(now()->diffInMinutes($l->clocked_in_at));
                            $hours = floor($elapsed / 60);
                            $mins = $elapsed % 60;
                            $msg .= "• <b>" . htmlspecialchars($sName) . "</b>: In at " . $l->clocked_in_at->format('H:i') . " ({$hours}h {$mins}m active)\n";
                        }
                    }
                    GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                    break;

                case '/staffbalance':
                    $target = trim($parts[1] ?? '');
                    if (!$target) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/staffbalance &lt;user_id_or_email&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $sUser = is_numeric($target) ? User::find($target) : User::where('email', $target)->first();
                    if (!$sUser) {
                        GeneralSettings::sendTelegramNotification("❌ Staff member not found for '{$target}'.", null, $targetChatId);
                        return;
                    }
                    $hourlyRate = $sUser->staffDetail ? (float)($sUser->staffDetail->hourly_rate ?? 0) : 0;
                    $timeLogs = StaffTimeLog::where('user_id', $sUser->id)->whereNotNull('clocked_out_at')->get();
                    $totalMinutes = $timeLogs->sum('total_minutes');
                    $totalHours = round($totalMinutes / 60, 2);
                    $totalEarned = round($totalHours * $hourlyRate, 2);

                    $entries = StaffLedgerEntry::where('user_id', $sUser->id)->get();
                    $reimbursements = $entries->where('type', 'reimbursement')->where('status', 'approved')->sum('amount');
                    $bonuses = $entries->where('type', 'bonus')->where('status', 'approved')->sum('amount');
                    $debts = $entries->where('type', 'debt')->where('status', 'approved')->sum('amount');
                    $netLedger = ($reimbursements + $bonuses) - $debts;

                    $totalGross = $totalEarned + $netLedger;
                    $totalPaidOut = StaffPayoutRequest::where('user_id', $sUser->id)->whereIn('status', ['approved', 'paid'])->sum('amount');
                    $pendingPayouts = StaffPayoutRequest::where('user_id', $sUser->id)->where('status', 'pending')->sum('amount');
                    $availableBalance = max(0, $totalGross - $totalPaidOut - $pendingPayouts);

                    $bMsg = "💰 <b>Synchronized Staff Financial Ledger</b>\n"
                          . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                          . "👤 <b>Staff:</b> " . htmlspecialchars($sUser->name) . " ({$sUser->email})\n"
                          . "⏱️ <b>Hourly Rate:</b> $" . number_format($hourlyRate, 2) . "/hr\n"
                          . "🕒 <b>Hours Worked:</b> {$totalHours} hrs\n"
                          . "💵 <b>Accumulated Wages:</b> $" . number_format($totalEarned, 2) . "\n"
                          . "📊 <b>Net Adjustments:</b> " . ($netLedger >= 0 ? '+' : '-') . "$" . number_format(abs($netLedger), 2) . "\n"
                          . "💳 <b>Disbursed / Paid:</b> $" . number_format($totalPaidOut, 2) . "\n"
                          . "⏳ <b>Pending Holds:</b> $" . number_format($pendingPayouts, 2) . "\n"
                          . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                          . "💎 <b>Available Claimable Balance:</b> $" . number_format($availableBalance, 2) . "\n";
                    GeneralSettings::sendTelegramNotification($bMsg, null, $targetChatId);
                    break;

                case '/documents':
                    $docs = \App\Models\CaseDocument::with(['case', 'case.client'])->where('requires_signature', true)->where('is_signed', false)->take(6)->get();
                    if ($docs->isEmpty()) {
                        GeneralSettings::sendTelegramNotification("📄 <b>No pending unsigned documents.</b> All client case documents are executed.", null, $targetChatId);
                        return;
                    }
                    $msg = "📄 <b>Case Documents Awaiting Execution (" . $docs->count() . ")</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    foreach ($docs as $d) {
                        $cNum = $d->case ? ($d->case->case_number ?: '#' . $d->case->id) : 'N/A';
                        $clName = ($d->case && $d->case->client) ? $d->case->client->name : 'Client';
                        $msg .= "• <b>" . htmlspecialchars($d->document_title) . "</b>\n  └ Case: {$cNum} ({$clName}) [Awaiting Sign]\n";
                    }
                    GeneralSettings::sendTelegramNotification($msg, null, $targetChatId);
                    break;

                case '/broadcast':
                    $bText = substr($text, 11);
                    if (empty(trim($bText))) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/broadcast &lt;announcement text&gt;</code>", null, $targetChatId);
                        return;
                    }
                    GeneralSettings::sendTelegramNotification("📢 <b>Practice Announcement Broadcasted:</b>\n" . htmlspecialchars(trim($bText)), null, $targetChatId);
                    break;

                case '/cancel':
                    $this->clearFlow($targetChatId);
                    GeneralSettings::sendTelegramNotification("🛑 <b>Guided flow cancelled.</b>\nType /help to see all commands.", null, $targetChatId);
                    break;

                case '/case':
                    $ref = trim($parts[1] ?? '');
                    if (!$ref) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/case &lt;case_id or CS-number&gt;</code>\n<i>Example:</i> <code>/case CS-123456</code>", null, $targetChatId);
                        return;
                    }
                    $this->sendCaseCard($ref, $targetChatId);
                    break;

                case '/casestatus':
                    $ref = trim($parts[1] ?? '');
                    $newStatus = strtolower(trim($parts[2] ?? ''));
                    $allowedStatuses = ['pending', 'active', 'suspended', 'resolved'];
                    if ($ref && $newStatus) {
                        $case = $this->resolveCaseRef($ref);
                        if (!$case) {
                            GeneralSettings::sendTelegramNotification("❌ Case not found for '{$ref}'.", null, $targetChatId);
                        } elseif (!in_array($newStatus, $allowedStatuses, true)) {
                            GeneralSettings::sendTelegramNotification("⚠️ Invalid status '{$newStatus}'.\nUse: <code>pending</code>, <code>active</code>, <code>suspended</code> or <code>resolved</code>.", null, $targetChatId);
                        } else {
                            $case->update(['status' => $newStatus]);
                            try { ActivityLog::log('Case Status Updated (Telegram)', 'Case ' . $case->case_number . ' -> ' . strtoupper($newStatus)); } catch (\Throwable $e) {}
                            GeneralSettings::sendTelegramNotification("✅ <b>Case {$case->case_number} status set to " . ucfirst($newStatus) . ".</b>", null, $targetChatId);
                            $this->sendCaseCard($case->id, $targetChatId);
                        }
                    } elseif ($ref) {
                        $case = $this->resolveCaseRef($ref);
                        if (!$case) {
                            GeneralSettings::sendTelegramNotification("❌ Case not found for '{$ref}'.", null, $targetChatId);
                        } else {
                            $this->startFlow($targetChatId, 'casestatus', ['status'], ['case_id' => $case->id]);
                            GeneralSettings::sendTelegramNotification("💼 <b>" . htmlspecialchars($case->case_number) . " — " . htmlspecialchars($case->title ?: 'Case') . "</b>\n" . $this->flowStepPrompt('casestatus', 'status', []), null, $targetChatId);
                        }
                    } else {
                        $this->startFlow($targetChatId, 'casestatus', ['case', 'status'], []);
                        GeneralSettings::sendTelegramNotification($this->flowStepPrompt('casestatus', 'case', []), null, $targetChatId);
                    }
                    break;

                case '/addcase':
                    $clientRef = trim($parts[1] ?? '');
                    if ($clientRef) {
                        $client = $this->resolveUserRef($clientRef);
                        if (!$client) {
                            GeneralSettings::sendTelegramNotification("❌ Client not found for '{$clientRef}'. Use ID, email or name from /find.", null, $targetChatId);
                            return;
                        }
                        $this->startFlow($targetChatId, 'addcase', ['title', 'description', 'attorney'], ['client_id' => $client->id]);
                        GeneralSettings::sendTelegramNotification("📁 <b>New Case for " . htmlspecialchars($client->name) . "</b>\n" . $this->flowStepPrompt('addcase', 'title', []), null, $targetChatId);
                    } else {
                        $this->startFlow($targetChatId, 'addcase', ['client', 'title', 'description', 'attorney'], []);
                        GeneralSettings::sendTelegramNotification($this->flowStepPrompt('addcase', 'client', []), null, $targetChatId);
                    }
                    break;

                case '/newinvoice':
                    $clientRef = trim($parts[1] ?? '');
                    if ($clientRef) {
                        $client = $this->resolveUserRef($clientRef);
                        if (!$client) {
                            GeneralSettings::sendTelegramNotification("❌ Client not found for '{$clientRef}'. Use ID, email or name from /find.", null, $targetChatId);
                            return;
                        }
                        $this->startFlow($targetChatId, 'newinvoice', ['case', 'amount', 'description', 'due'], ['client_id' => $client->id]);
                        GeneralSettings::sendTelegramNotification("🧾 <b>New Invoice for " . htmlspecialchars($client->name) . "</b>\n" . $this->flowStepPrompt('newinvoice', 'case', []), null, $targetChatId);
                    } else {
                        $this->startFlow($targetChatId, 'newinvoice', ['client', 'case', 'amount', 'description', 'due'], []);
                        GeneralSettings::sendTelegramNotification($this->flowStepPrompt('newinvoice', 'client', []), null, $targetChatId);
                    }
                    break;

                case '/invoice':
                    $ref = trim($parts[1] ?? '');
                    if (!$ref) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/invoice &lt;invoice_id or INV-number&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $inv = $this->resolveInvoiceRef($ref);
                    if (!$inv) {
                        GeneralSettings::sendTelegramNotification("❌ Invoice not found for '{$ref}'.", null, $targetChatId);
                        return;
                    }
                    $this->sendInvoiceCard($inv, $targetChatId);
                    break;

                case '/markpaid':
                    $ref = trim($parts[1] ?? '');
                    $inv = $ref ? $this->resolveInvoiceRef($ref) : null;
                    if (!$inv) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/markpaid &lt;invoice_id or INV-number&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $inv->update(['status' => 'paid', 'payment_submitted_at' => now()]);
                    try { ActivityLog::log('Invoice Marked Paid (Telegram)', 'Invoice ' . $inv->invoice_number . ' marked paid.'); } catch (\Throwable $e) {}
                    GeneralSettings::sendTelegramNotification("✅ <b>Invoice {$inv->invoice_number} marked PAID</b> ($" . number_format($inv->amount, 2) . ").", null, $targetChatId);
                    break;

                case '/sendinvoice':
                    $ref = trim($parts[1] ?? '');
                    $inv = $ref ? $this->resolveInvoiceRef($ref) : null;
                    if (!$inv) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/sendinvoice &lt;invoice_id or INV-number&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $sent = $this->sendInvoiceEmail($inv);
                    GeneralSettings::sendTelegramNotification($sent ? "📧 <b>Invoice {$inv->invoice_number} emailed to " . htmlspecialchars($inv->client->email ?? 'client') . ".</b>" : "⚠️ Email failed for invoice {$inv->invoice_number} — please check SMTP settings.", null, $targetChatId);
                    break;

                case '/settings':
                    $settingsMsg = "⚙️ <b>Website Contact Settings</b>\n"
                                 . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                                 . "🏢 <b>Address:</b> " . htmlspecialchars($this->currentSettingValue('address')) . "\n"
                                 . "📞 <b>Phone:</b> " . htmlspecialchars($this->currentSettingValue('phone')) . "\n"
                                 . "📧 <b>Email:</b> " . htmlspecialchars($this->currentSettingValue('email')) . "\n"
                                 . "💬 <b>WhatsApp:</b> " . htmlspecialchars($this->currentSettingValue('whatsapp')) . "\n"
                                 . "🕐 <b>Hours:</b> " . htmlspecialchars($this->currentSettingValue('hours')) . "\n\n"
                                 . "👇 Tap a field, then reply with the new value:";
                    $settingsKeyboard = [
                        'inline_keyboard' => [
                            [
                                ['text' => '🏢 Address', 'callback_data' => 'setfield:address'],
                                ['text' => '📞 Phone', 'callback_data' => 'setfield:phone'],
                            ],
                            [
                                ['text' => '📧 Email', 'callback_data' => 'setfield:email'],
                                ['text' => '💬 WhatsApp', 'callback_data' => 'setfield:whatsapp'],
                            ],
                            [
                                ['text' => '🕐 Business Hours', 'callback_data' => 'setfield:hours'],
                            ],
                        ]
                    ];
                    GeneralSettings::sendTelegramNotification($settingsMsg, $settingsKeyboard, $targetChatId);
                    break;

                case '/setsetting':
                    $field = strtolower(trim($parts[1] ?? ''));
                    $value = trim($parts[2] ?? '');
                    if (!$field || $value === '') {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/setsetting &lt;address|phone|email|whatsapp|hours|sitename|tagline&gt; &lt;new value&gt;</code>\n<i>Example:</i> <code>/setsetting phone (216) 555-0100</code>\nOr type /settings and tap a button.", null, $targetChatId);
                        return;
                    }
                    $res = $this->applySettingField($field, $value);
                    GeneralSettings::sendTelegramNotification($res['message'], null, $targetChatId);
                    break;

                case '/setaddress':
                case '/setphone':
                case '/setemail':
                case '/setwhatsapp':
                case '/sethours':
                    $fieldMap = ['/setaddress' => 'address', '/setphone' => 'phone', '/setemail' => 'email', '/setwhatsapp' => 'whatsapp', '/sethours' => 'hours'];
                    $field = $fieldMap[$command];
                    $value = trim(substr($text, strlen($command)));
                    if ($value === '') {
                        $labels = $this->settingFieldLabels();
                        $this->startFlow($targetChatId, 'setfield', ['value'], ['field' => $field]);
                        $hint = ($field === 'hours') ? "\nUse | between two lines." : '';
                        GeneralSettings::sendTelegramNotification("✏️ <b>Set " . $labels[$field]['label'] . "</b>{$hint}\n👉 Reply with the new value (or /cancel to stop):", null, $targetChatId);
                    } else {
                        $res = $this->applySettingField($field, $value);
                        GeneralSettings::sendTelegramNotification($res['message'], null, $targetChatId);
                    }
                    break;

                case '/appointments':
                case '/leads':
                    try {
                        $appts = Appointment::orderBy('id', 'desc')->take(6)->get();
                        if ($appts->isEmpty()) {
                            GeneralSettings::sendTelegramNotification("📥 <b>No consultation requests yet.</b>", null, $targetChatId);
                            return;
                        }
                        $apptMsg = "📥 <b>Latest Consultation Requests</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                        foreach ($appts as $a) {
                            $apptMsg .= "• <b>" . htmlspecialchars($a->name) . "</b> — " . htmlspecialchars($a->phone ?? 'no phone') . "\n"
                                      . "  📧 " . htmlspecialchars($a->email) . "\n";
                            if (!empty($a->service_type)) {
                                $apptMsg .= "  ⚖️ " . htmlspecialchars($a->service_type . (!empty($a->service_type_other) ? ' — ' . $a->service_type_other : '')) . "\n";
                            }
                            if (!empty($a->amount_bracket)) {
                                $apptMsg .= "  💰 " . htmlspecialchars($a->amount_bracket . (!empty($a->amount_bracket_other) ? ' — ' . $a->amount_bracket_other : '')) . "\n";
                            }
                            if (!empty($a->urgency)) {
                                $apptMsg .= "  🚨 " . htmlspecialchars($a->urgency . (!empty($a->urgency_other) ? ' — ' . $a->urgency_other : '')) . "\n";
                            }
                            if (!empty($a->appointment_date)) {
                                $apptMsg .= "  📅 Preferred: " . \Illuminate\Support\Carbon::parse($a->appointment_date)->format('M d, Y h:i A') . "\n";
                            }
                        }
                        $apptMsg .= "\n<i>Full details in portal → Appointments.</i>";
                        GeneralSettings::sendTelegramNotification($apptMsg, null, $targetChatId);
                    } catch (\Throwable $e) {
                        GeneralSettings::sendTelegramNotification("⚠️ Appointments error: " . $e->getMessage(), null, $targetChatId);
                    }
                    break;

                case '/find':
                    $queryText = trim(substr($text, 6));
                    if ($queryText === '') {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/find &lt;name, email or phone&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $foundUsers = User::where(function ($q) use ($queryText) {
                        $q->where('name', 'like', "%{$queryText}%")
                          ->orWhere('email', 'like', "%{$queryText}%")
                          ->orWhere('phone', 'like', "%{$queryText}%");
                    })->orderBy('id', 'desc')->take(5)->get();
                    $foundCases = ClientCase::with('client')->where(function ($q) use ($queryText) {
                        $q->where('title', 'like', "%{$queryText}%")
                          ->orWhere('case_number', 'like', "%{$queryText}%");
                    })->orderBy('id', 'desc')->take(5)->get();
                    $foundInvoices = Invoice::with('client')->where('invoice_number', 'like', "%{$queryText}%")->orderBy('id', 'desc')->take(5)->get();

                    if ($foundUsers->isEmpty() && $foundCases->isEmpty() && $foundInvoices->isEmpty()) {
                        GeneralSettings::sendTelegramNotification("🔎 <b>No matches for '{$queryText}'.</b>\nTry a full email, a case/invoice number, or part of a name.", null, $targetChatId);
                        return;
                    }
                    $findMsg = "🔎 <b>Search: " . htmlspecialchars($queryText) . "</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    $findKeyboard = ['inline_keyboard' => []];
                    foreach ($foundUsers as $fu) {
                        $findMsg .= "👤 <b>" . htmlspecialchars($fu->name) . "</b> (#{$fu->id}) — " . htmlspecialchars($fu->email) . "\n";
                        $findKeyboard['inline_keyboard'][] = [['text' => '👤 ' . mb_substr($fu->name, 0, 30) . ' — view card', 'callback_data' => "user_info:{$fu->id}"]];
                    }
                    foreach ($foundCases as $fc) {
                        $fcClient = $fc->client ? $fc->client->name : 'N/A';
                        $findMsg .= "💼 <b>" . htmlspecialchars($fc->case_number ?: ('#' . $fc->id)) . "</b> — " . htmlspecialchars($fc->title ?: 'Case') . " ({$fcClient}) [" . ucfirst($fc->status ?? '') . "]\n";
                        $findKeyboard['inline_keyboard'][] = [['text' => '💼 ' . mb_substr($fc->case_number ?: ('Case #' . $fc->id), 0, 34) . ' — case card', 'callback_data' => "caseinfo:{$fc->id}"]];
                    }
                    foreach ($foundInvoices as $fi) {
                        $fiClient = $fi->client ? $fi->client->name : 'N/A';
                        $findMsg .= "🧾 <b>" . htmlspecialchars($fi->invoice_number) . "</b> — $" . number_format($fi->amount, 2) . " ({$fiClient}) [" . ucfirst($fi->status ?? '') . "]\n";
                    }
                    $findMsg .= "\n<i>Tap a button below to open a client or case card.</i>";
                    GeneralSettings::sendTelegramNotification($findMsg, empty($findKeyboard['inline_keyboard']) ? null : $findKeyboard, $targetChatId);
                    break;

                case '/updateuser':
                    $target = trim($parts[1] ?? '');
                    $rest = trim($parts[2] ?? '');
                    $restParts = $rest !== '' ? explode(' ', $rest, 2) : [];
                    $field = strtolower(trim($restParts[0] ?? ''));
                    $value = trim($restParts[1] ?? '');
                    $editableFields = ['name', 'phone', 'email', 'address'];
                    $targetUser = $target ? $this->resolveUserRef($target) : null;
                    if (!$targetUser || !in_array($field, $editableFields, true)) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/updateuser &lt;id/email&gt; &lt;name|phone|email|address&gt; &lt;value&gt;</code>\n<i>Example:</i> <code>/updateuser john@mail.com phone (555) 123-4567</code>\nOmit the value and the bot will ask you for it.", null, $targetChatId);
                        return;
                    }
                    if ($value === '') {
                        $this->startFlow($targetChatId, 'updateuser', ['value'], ['user_id' => $targetUser->id, 'field' => $field]);
                        GeneralSettings::sendTelegramNotification("✏️ <b>Update " . htmlspecialchars($targetUser->name) . "'s {$field}</b>\nCurrent: <code>" . htmlspecialchars((string)($targetUser->{$field} ?? '')) . "</code>\n👉 Reply with the new value (or /cancel to stop):", null, $targetChatId);
                    } else {
                        $targetUser->update([$field => $value]);
                        try { ActivityLog::log('User Updated (Telegram)', "Updated {$field} for {$targetUser->name} (#{$targetUser->id})"); } catch (\Throwable $e) {}
                        GeneralSettings::sendTelegramNotification("✅ <b>" . htmlspecialchars($targetUser->name) . "'s {$field} updated</b> to <code>" . htmlspecialchars($value) . "</code>.", null, $targetChatId);
                    }
                    break;

                case '/addtask':
                    $staffRef = trim($parts[1] ?? '');
                    $taskTitle = trim($parts[2] ?? '');
                    if ($staffRef && $taskTitle) {
                        $staffUser = $this->resolveUserRef($staffRef);
                        if (!$staffUser) {
                            GeneralSettings::sendTelegramNotification("❌ Staff member not found for '{$staffRef}'.", null, $targetChatId);
                            return;
                        }
                        $task = StaffTask::create([
                            'staff_user_id' => $staffUser->id,
                            'title' => $taskTitle,
                            'description' => '',
                            'due_date' => null,
                            'status' => 'pending',
                        ]);
                        try { ActivityLog::log('Task Created (Telegram)', "Task #{$task->id} \"{$taskTitle}\" assigned to {$staffUser->name}"); } catch (\Throwable $e) {}
                        GeneralSettings::sendTelegramNotification("✅ <b>Task #{$task->id} assigned to " . htmlspecialchars($staffUser->name) . "</b>\n📋 <i>" . htmlspecialchars($taskTitle) . "</i>", null, $targetChatId);
                    } elseif ($staffRef) {
                        $staffUser = $this->resolveUserRef($staffRef);
                        if (!$staffUser) {
                            GeneralSettings::sendTelegramNotification("❌ Staff member not found for '{$staffRef}'.", null, $targetChatId);
                            return;
                        }
                        $this->startFlow($targetChatId, 'addtask', ['title', 'due'], ['staff_id' => $staffUser->id]);
                        GeneralSettings::sendTelegramNotification("📋 <b>New Task for " . htmlspecialchars($staffUser->name) . "</b>\n" . $this->flowStepPrompt('addtask', 'title', []), null, $targetChatId);
                    } else {
                        $this->startFlow($targetChatId, 'addtask', ['staff', 'title', 'due'], []);
                        GeneralSettings::sendTelegramNotification($this->flowStepPrompt('addtask', 'staff', []), null, $targetChatId);
                    }
                    break;

                case '/startchat':
                case '/message':
                    $ref = trim($parts[1] ?? '');
                    if (!$ref) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/startchat &lt;client id/email&gt;</code>\n<i>Example:</i> <code>/startchat john@mail.com</code>", null, $targetChatId);
                        return;
                    }
                    $chatUser = $this->resolveUserRef($ref);
                    if (!$chatUser) {
                        GeneralSettings::sendTelegramNotification("❌ User not found for '{$ref}'. Try /find first.", null, $targetChatId);
                        return;
                    }
                    $chatConvo = $this->findUserConversation($chatUser->id);
                    if (!$chatConvo) {
                        GeneralSettings::sendTelegramNotification("💬 <b>No chat thread with " . htmlspecialchars($chatUser->name) . " yet.</b>\nOpen that client in the portal chat once and send the first message — after that you can reply here anytime with <code>/startchat</code> or by replying to any alert.", null, $targetChatId);
                        return;
                    }
                    $this->startFlow($targetChatId, 'startchat', ['message'], ['conversation_id' => $chatConvo->id, 'user_name' => $chatUser->name]);
                    GeneralSettings::sendTelegramNotification($this->flowStepPrompt('startchat', 'message', ['user_name' => $chatUser->name]), null, $targetChatId);
                    break;

                case '/kyc':
                    try {
                        $kycDocs = ClientKycDocument::with('client')->orderBy('id', 'desc')->take(8)->get();
                        if ($kycDocs->isEmpty()) {
                            GeneralSettings::sendTelegramNotification("🪪 <b>No KYC documents submitted yet.</b>", null, $targetChatId);
                            return;
                        }
                        $kycMsg = "🪪 <b>Latest Client KYC Documents</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                        foreach ($kycDocs as $kd) {
                            $kdClient = $kd->client ? $kd->client->name : 'Unknown client';
                            $kycMsg .= "• <b>" . htmlspecialchars($kd->document_type ?: 'Document') . "</b> — " . htmlspecialchars($kdClient) . "\n"
                                     . "  └ Status: <b>" . ucfirst($kd->status ?? 'pending') . "</b> • " . ($kd->created_at ? $kd->created_at->format('M d, Y') : '') . "\n";
                        }
                        $kycMsg .= "\n<i>Review files in portal → Clients → KYC.</i>";
                        GeneralSettings::sendTelegramNotification($kycMsg, null, $targetChatId);
                    } catch (\Throwable $e) {
                        GeneralSettings::sendTelegramNotification("⚠️ KYC error: " . $e->getMessage(), null, $targetChatId);
                    }
                    break;

                case '/activity':
                    try {
                        $logs = ActivityLog::orderBy('id', 'desc')->take(8)->get();
                        if ($logs->isEmpty()) {
                            GeneralSettings::sendTelegramNotification("📜 <b>No recent activity recorded.</b>", null, $targetChatId);
                            return;
                        }
                        $actMsg = "📜 <b>Recent Admin Activity</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                        foreach ($logs as $lg) {
                            $actMsg .= "• <b>" . htmlspecialchars($lg->action ?? 'Activity') . "</b>"
                                     . (!empty($lg->description) ? " — " . htmlspecialchars(mb_substr($lg->description, 0, 90)) : '')
                                     . "\n  └ " . ($lg->created_at ? $lg->created_at->format('M d, H:i') : '') . "\n";
                        }
                        GeneralSettings::sendTelegramNotification($actMsg, null, $targetChatId);
                    } catch (\Throwable $e) {
                        GeneralSettings::sendTelegramNotification("⚠️ Activity error: " . $e->getMessage(), null, $targetChatId);
                    }
                    break;

                default:
                    GeneralSettings::sendTelegramNotification("❓ Unknown command. Type <b>/help</b> for list of commands.", null, $targetChatId);
                    break;
            }
        } catch (\Throwable $e) {
            Log::error('Telegram command error: ' . $e->getMessage());
            GeneralSettings::sendTelegramNotification("⚠️ Error executing command: " . $e->getMessage(), null, $targetChatId);
        }
    }

    // ============ Guided reply-based flows (Cache-backed, 30 min TTL) ============

    private function tgFlowKey($chatId)
    {
        return 'tg_flow_' . $chatId;
    }

    private function startFlow($chatId, $name, $steps, $data = [])
    {
        Cache::put($this->tgFlowKey($chatId), [
            'name' => $name,
            'steps' => $steps,
            'index' => 0,
            'data' => $data,
        ], now()->addMinutes(30));
    }

    private function clearFlow($chatId)
    {
        if ($chatId) {
            Cache::forget($this->tgFlowKey($chatId));
        }
    }

    private function flowStepPrompt($name, $step, $data = [])
    {
        $prompts = [
            'addcase' => [
                'client' => "📁 <b>New Case — Who is the client?</b>\nReply with client ID, email, or name.\n<i>Example: 12 or john@mail.com</i>\n/cancel to stop.",
                'title' => "📁 <b>New Case — Case title</b>\nReply with a short title, e.g. <code>IRS Audit Defense 2024</code>",
                'description' => "📁 <b>New Case — Details</b>\nReply with a short description, or <code>skip</code>.",
                'attorney' => "📁 <b>New Case — Attorney</b>\nReply with attorney ID/email/name, or <code>skip</code>.",
            ],
            'newinvoice' => [
                'client' => "🧾 <b>New Invoice — Client?</b>\nReply with client ID, email, or name.",
                'case' => "🧾 <b>New Invoice — Related case?</b>\nReply with case ID or CS-number, or <code>skip</code>.",
                'amount' => "🧾 <b>New Invoice — Amount ($)</b>\nReply with the amount, e.g. <code>2500</code>",
                'description' => "🧾 <b>New Invoice — Description</b>\nReply with a short description, or <code>skip</code>.",
                'due' => "🧾 <b>New Invoice — Due date</b>\nReply like <code>2026-12-20</code>, or <code>skip</code> (= 14 days from today).",
            ],
            'casestatus' => [
                'case' => "💼 <b>Set Case Status — Which case?</b>\nReply with case ID or CS-number.\n/cancel to stop.",
                'status' => "💼 <b>New status?</b>\nReply: <code>pending</code>, <code>active</code>, <code>suspended</code> or <code>resolved</code>.",
            ],
            'addtask' => [
                'staff' => "📋 <b>New Task — Assign to which staff member?</b>\nReply with staff ID, email, or name.",
                'title' => "📋 <b>New Task — Title</b>\nReply with the task title.",
                'due' => "📋 <b>New Task — Due date</b>\nReply like <code>2026-12-20</code>, or <code>skip</code>.",
            ],
            'updateuser' => [
                'value' => "✏️ Reply with the new value:",
            ],
            'startchat' => [
                'message' => "💬 <b>Message to " . htmlspecialchars($data['user_name'] ?? 'client') . "</b>\nType your message now — it will post straight into their chat thread.\n/cancel to stop.",
            ],
            'setfield' => [
                'value' => "✏️ Reply with the new value:",
            ],
        ];

        return $prompts[$name][$step] ?? "👉 Reply with your answer (or /cancel to stop):";
    }

    /**
     * Advance an active guided flow with the admin's plain-text reply.
     * Returns true when the message was consumed by a flow.
     */
    private function advanceFlow($chatId, $text)
    {
        $flow = Cache::get($this->tgFlowKey($chatId));
        if (!$flow || empty($flow['steps'])) {
            return false;
        }

        $text = trim($text);
        if ($text === '') {
            return true;
        }

        $stepName = $flow['steps'][$flow['index']] ?? null;
        if ($stepName === null) {
            $this->clearFlow($chatId);
            return false;
        }

        try {
            $retry = null;
            $isSkip = strtolower($text) === 'skip';

            if ($flow['name'] === 'addcase' && $stepName === 'client') {
                $client = $this->resolveUserRef($text);
                if (!$client) {
                    $retry = "❌ No client found for '{$text}'. Try /find first, then reply with ID or email.";
                } else {
                    $flow['data']['client_id'] = $client->id;
                }
            } elseif ($flow['name'] === 'addcase' && $stepName === 'attorney' && !$isSkip) {
                $attorney = $this->resolveUserRef($text);
                if (!$attorney) {
                    $retry = "❌ No attorney found for '{$text}'. Reply with ID/email/name, or <code>skip</code>.";
                } else {
                    $flow['data']['attorney_id'] = $attorney->id;
                }
            } elseif ($flow['name'] === 'newinvoice' && $stepName === 'client') {
                $client = $this->resolveUserRef($text);
                if (!$client) {
                    $retry = "❌ No client found for '{$text}'. Try /find first, then reply with ID or email.";
                } else {
                    $flow['data']['client_id'] = $client->id;
                }
            } elseif ($flow['name'] === 'newinvoice' && $stepName === 'case' && !$isSkip) {
                $case = $this->resolveCaseRef($text);
                if (!$case) {
                    $retry = "❌ No case found for '{$text}'. Reply with case ID/CS-number, or <code>skip</code>.";
                } else {
                    $flow['data']['case_id'] = $case->id;
                }
            } elseif ($flow['name'] === 'newinvoice' && $stepName === 'amount') {
                $cleanAmount = str_replace(['$', ','], '', $text);
                if (!is_numeric($cleanAmount) || floatval($cleanAmount) <= 0) {
                    $retry = "❌ '{$text}' is not a valid amount. Reply with a number like <code>2500</code>.";
                } else {
                    $flow['data']['amount'] = floatval($cleanAmount);
                }
            } elseif ($flow['name'] === 'newinvoice' && $stepName === 'due' && !$isSkip) {
                if (!strtotime($text)) {
                    $retry = "❌ Couldn't read that date. Reply like <code>2026-12-20</code>, or <code>skip</code>.";
                } else {
                    $flow['data']['due_date'] = date('Y-m-d', strtotime($text));
                }
            } elseif ($flow['name'] === 'casestatus' && $stepName === 'case') {
                $case = $this->resolveCaseRef($text);
                if (!$case) {
                    $retry = "❌ No case found for '{$text}'. Reply with case ID or CS-number.";
                } else {
                    $flow['data']['case_id'] = $case->id;
                }
            } elseif ($flow['name'] === 'casestatus' && $stepName === 'status') {
                if (!in_array(strtolower($text), ['pending', 'active', 'suspended', 'resolved'], true)) {
                    $retry = "❌ '{$text}' isn't a valid status. Reply: <code>pending</code>, <code>active</code>, <code>suspended</code> or <code>resolved</code>.";
                }
            } elseif ($flow['name'] === 'addtask' && $stepName === 'staff') {
                $staff = $this->resolveUserRef($text);
                if (!$staff) {
                    $retry = "❌ No staff member found for '{$text}'. Reply with ID, email or name.";
                } else {
                    $flow['data']['staff_id'] = $staff->id;
                }
            } elseif ($flow['name'] === 'addtask' && $stepName === 'due' && !$isSkip) {
                if (!strtotime($text)) {
                    $retry = "❌ Couldn't read that date. Reply like <code>2026-12-20</code>, or <code>skip</code>.";
                }
            }

            if ($retry) {
                GeneralSettings::sendTelegramNotification($retry . "\n\n" . $this->flowStepPrompt($flow['name'], $stepName, $flow['data']), null, $chatId);
                return true;
            }

            $flow['data'][$stepName] = $text;
            $flow['index']++;

            if ($flow['index'] < count($flow['steps'])) {
                Cache::put($this->tgFlowKey($chatId), $flow, now()->addMinutes(30));
                GeneralSettings::sendTelegramNotification($this->flowStepPrompt($flow['name'], $flow['steps'][$flow['index']], $flow['data']), null, $chatId);
                return true;
            }

            $this->clearFlow($chatId);
            $this->finishFlow($flow['name'], $flow['data'], $chatId);
            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram flow error: ' . $e->getMessage());
            $this->clearFlow($chatId);
            GeneralSettings::sendTelegramNotification("⚠️ Flow error: " . $e->getMessage() . "\nType /cancel and try again.", null, $chatId);
            return true;
        }
    }

    private function finishFlow($name, $data, $chatId)
    {
        if ($name === 'setfield') {
            $res = $this->applySettingField($data['field'] ?? '', $data['value'] ?? '');
            GeneralSettings::sendTelegramNotification($res['message'], null, $chatId);
            return;
        }

        if ($name === 'updateuser') {
            $user = User::find($data['user_id'] ?? 0);
            $field = $data['field'] ?? '';
            if ($user && in_array($field, ['name', 'phone', 'email', 'address'], true)) {
                $user->update([$field => $data['value'] ?? '']);
                try { ActivityLog::log('User Updated (Telegram)', "Updated {$field} for {$user->name} (#{$user->id})"); } catch (\Throwable $e) {}
                GeneralSettings::sendTelegramNotification("✅ <b>" . htmlspecialchars($user->name) . "'s {$field} updated</b> to <code>" . htmlspecialchars($data['value'] ?? '') . "</code>.", null, $chatId);
            }
            return;
        }

        if ($name === 'startchat') {
            $res = TelegramApprovalService::sendClientReplyFromTelegram($data['conversation_id'] ?? 0, $data['message'] ?? '');
            GeneralSettings::sendTelegramNotification(($res['success'] ? '✅ ' : '⚠️ ') . $res['message'], null, $chatId);
            return;
        }

        if ($name === 'casestatus') {
            $case = ClientCase::find($data['case_id'] ?? 0);
            $status = strtolower(trim($data['status'] ?? 'active'));
            if ($case && in_array($status, ['pending', 'active', 'suspended', 'resolved'], true)) {
                $case->update(['status' => $status]);
                try { ActivityLog::log('Case Status Updated (Telegram)', 'Case ' . $case->case_number . ' -> ' . strtoupper($status)); } catch (\Throwable $e) {}
                GeneralSettings::sendTelegramNotification("✅ <b>Case {$case->case_number} status set to " . ucfirst($status) . ".</b>", null, $chatId);
                $this->sendCaseCard($case->id, $chatId);
            }
            return;
        }

        if ($name === 'addcase') {
            do {
                $caseNumber = 'CS-' . rand(100000, 999999);
            } while (ClientCase::where('case_number', $caseNumber)->exists());

            $description = (strtolower(trim($data['description'] ?? '')) === 'skip') ? '' : ($data['description'] ?? '');
            $case = ClientCase::create([
                'case_number' => $caseNumber,
                'title' => $data['title'] ?? 'New Case',
                'description' => $description,
                'client_id' => $data['client_id'] ?? null,
                'attorney_id' => $data['attorney_id'] ?? null,
                'status' => 'active',
            ]);
            try { ActivityLog::log('Case Created (Telegram)', 'Created case ' . $case->case_number . ': "' . $case->title . '"'); } catch (\Throwable $e) {}
            $client = $case->client;
            GeneralSettings::sendTelegramNotification("✅ <b>Case {$caseNumber} created</b>" . ($client ? " for <b>" . htmlspecialchars($client->name) . "</b>" : '') . "\n📋 <i>" . htmlspecialchars($case->title) . "</i>", null, $chatId);
            $this->sendCaseCard($case->id, $chatId);
            return;
        }

        if ($name === 'newinvoice') {
            do {
                $invoiceNumber = 'INV-' . rand(100000, 999999);
            } while (Invoice::where('invoice_number', $invoiceNumber)->exists());

            $description = (strtolower(trim($data['description'] ?? '')) === 'skip') ? '' : ($data['description'] ?? '');
            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'client_id' => $data['client_id'] ?? null,
                'case_id' => $data['case_id'] ?? null,
                'amount' => floatval(str_replace(['$', ','], '', (string)($data['amount'] ?? 0))),
                'due_date' => $data['due_date'] ?? now()->addDays(14)->toDateString(),
                'status' => 'unpaid',
                'description' => $description,
            ]);
            try { ActivityLog::log('Invoice Created (Telegram)', 'Generated invoice ' . $invoice->invoice_number . ' for ' . ($invoice->client->name ?? 'client')); } catch (\Throwable $e) {}
            GeneralSettings::sendTelegramNotification("✅ <b>Invoice {$invoiceNumber} created</b> — $" . number_format($invoice->amount, 2) . " due " . \Illuminate\Support\Carbon::parse($invoice->due_date)->format('M d, Y') . ".", null, $chatId);
            $this->sendInvoiceCard($invoice, $chatId);
            return;
        }

        if ($name === 'addtask') {
            $dueRaw = trim($data['due'] ?? '');
            $task = StaffTask::create([
                'staff_user_id' => $data['staff_id'] ?? null,
                'title' => $data['title'] ?? 'New Task',
                'description' => '',
                'due_date' => ($dueRaw === '' || strtolower($dueRaw) === 'skip') ? null : date('Y-m-d', strtotime($dueRaw)),
                'status' => 'pending',
            ]);
            try { ActivityLog::log('Task Created (Telegram)', "Task #{$task->id} \"{$task->title}\" created"); } catch (\Throwable $e) {}
            $staff = $task->user;
            GeneralSettings::sendTelegramNotification("✅ <b>Task #{$task->id} created</b>" . ($staff ? " for <b>" . htmlspecialchars($staff->name) . "</b>" : '') . "\n📋 <i>" . htmlspecialchars($task->title) . "</i>", null, $chatId);
            return;
        }
    }

    private function resolveUserRef($ref)
    {
        $ref = trim((string)$ref);
        if ($ref === '') {
            return null;
        }
        if (is_numeric($ref)) {
            return User::find(intval($ref));
        }
        if (strpos($ref, '@') !== false) {
            return User::where('email', $ref)->first();
        }
        return User::where('name', 'like', "%{$ref}%")->orderBy('id', 'asc')->first();
    }

    private function resolveCaseRef($ref)
    {
        $ref = trim((string)$ref);
        if ($ref === '') {
            return null;
        }
        if (is_numeric($ref)) {
            return ClientCase::with(['client', 'attorney'])->find(intval($ref));
        }
        $case = ClientCase::with(['client', 'attorney'])->where('case_number', $ref)->first();
        if (!$case) {
            $case = ClientCase::with(['client', 'attorney'])->where('title', 'like', "%{$ref}%")->orderBy('id', 'desc')->first();
        }
        return $case;
    }

    private function resolveInvoiceRef($ref)
    {
        $ref = trim((string)$ref);
        if ($ref === '') {
            return null;
        }
        if (is_numeric($ref)) {
            return Invoice::with(['client', 'clientCase'])->find(intval($ref));
        }
        return Invoice::with(['client', 'clientCase'])->where('invoice_number', $ref)->first();
    }

    private function findUserConversation($userId)
    {
        return Conversation::whereHas('user', function ($q) use ($userId) {
            $q->where('users.id', $userId);
        })->orderBy('updated_at', 'desc')->first();
    }

    private function sendCaseCard($ref, $chatId)
    {
        $case = $ref instanceof ClientCase ? $ref : $this->resolveCaseRef($ref);
        if (!$case) {
            GeneralSettings::sendTelegramNotification("❌ Case not found for '{$ref}'. Try /find or /cases.", null, $chatId);
            return;
        }

        $clientName = $case->client ? $case->client->name : 'N/A';
        $attorneyName = $case->attorney ? $case->attorney->name : 'Unassigned';
        $msg = "💼 <b>Case " . htmlspecialchars($case->case_number ?: ('#' . $case->id)) . "</b>\n"
             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
             . "📋 <b>Title:</b> " . htmlspecialchars($case->title ?: '—') . "\n"
             . "👤 <b>Client:</b> " . htmlspecialchars($clientName) . "\n"
             . "👔 <b>Attorney:</b> " . htmlspecialchars($attorneyName) . "\n"
             . "📌 <b>Status:</b> " . ucfirst($case->status ?? '—') . (!empty($case->lifecycle_stage) ? " (" . htmlspecialchars($case->lifecycle_stage) . ")" : '') . "\n"
             . "📅 <b>Court Date:</b> " . (!empty($case->court_date) ? \Illuminate\Support\Carbon::parse($case->court_date)->format('M d, Y') : '—') . "\n"
             . "💰 <b>Claim:</b> $" . number_format(floatval($case->claim_amount ?? 0), 2) . "\n"
             . "📊 <b>Progress:</b> " . intval($case->progress_percent ?? 0) . "%\n\n"
             . "👇 <b>Tap to set status:</b>";

        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '⏳ Pending', 'callback_data' => "cstat:{$case->id}:pending"],
                    ['text' => '🟢 Active', 'callback_data' => "cstat:{$case->id}:active"],
                ],
                [
                    ['text' => '⏸ Suspended', 'callback_data' => "cstat:{$case->id}:suspended"],
                    ['text' => '✅ Resolved', 'callback_data' => "cstat:{$case->id}:resolved"],
                ],
                [
                    ['text' => '📄 Documents', 'callback_data' => "casedocs:{$case->id}"],
                ],
            ]
        ];
        if (!empty($case->client_id)) {
            $keyboard['inline_keyboard'][2][] = ['text' => '👤 Client card', 'callback_data' => "user_info:{$case->client_id}"];
        }

        GeneralSettings::sendTelegramNotification($msg, $keyboard, $chatId);
    }

    private function sendInvoiceCard($invoice, $chatId)
    {
        $clientName = $invoice->client ? $invoice->client->name : 'Client';
        $caseRef = $invoice->clientCase ? ($invoice->clientCase->case_number ?: ('#' . $invoice->clientCase->id)) : '—';
        $msg = "🧾 <b>Invoice " . htmlspecialchars($invoice->invoice_number) . "</b>\n"
             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
             . "👤 <b>Client:</b> " . htmlspecialchars($clientName) . "\n"
             . "💰 <b>Amount:</b> $" . number_format($invoice->amount, 2) . "\n"
             . "📌 <b>Status:</b> " . ucfirst($invoice->status ?? '—') . "\n"
             . "📅 <b>Due:</b> " . (!empty($invoice->due_date) ? \Illuminate\Support\Carbon::parse($invoice->due_date)->format('M d, Y') : '—') . "\n"
             . "💼 <b>Case:</b> " . htmlspecialchars($caseRef) . "\n"
             . (!empty($invoice->description) ? "📝 <b>Details:</b> " . htmlspecialchars(mb_substr($invoice->description, 0, 160)) . "\n" : "");

        $row = [];
        if (strtolower($invoice->status ?? '') !== 'paid') {
            $row[] = ['text' => '✅ Mark Paid', 'callback_data' => "invpaid:{$invoice->id}"];
        }
        $row[] = ['text' => '📧 Email Client', 'callback_data' => "invmail:{$invoice->id}"];
        $keyboard = ['inline_keyboard' => [$row]];
        if (!empty($invoice->case_id)) {
            $keyboard['inline_keyboard'][] = [['text' => '💼 View Case', 'callback_data' => "caseinfo:{$invoice->case_id}"]];
        }

        GeneralSettings::sendTelegramNotification($msg, $keyboard, $chatId);
    }

    private function sendInvoiceEmail($invoice)
    {
        try {
            $client = $invoice->client;
            if (!$client || empty($client->email)) {
                return false;
            }
            $subject = "Invoice Statement: " . $invoice->invoice_number;
            $bodyText = "We are pleased to submit the following invoice statement for professional services rendered to your account. Please find the summary below:\n\n"
                . "Invoice Number : " . $invoice->invoice_number . "\n"
                . "Amount Due : $" . number_format($invoice->amount, 2) . "\n"
                . "Due Date : " . (!empty($invoice->due_date) ? \Illuminate\Support\Carbon::parse($invoice->due_date)->format('M d, Y') : 'N/A') . "\n"
                . "Payment Status : " . strtoupper($invoice->status ?? '') . "\n";
            if ($invoice->description) {
                $bodyText .= "\n" . $invoice->description . "\n";
            }
            $bodyText .= "\nTo view the complete itemized invoice, download a PDF statement, or print layout receipts, please log into your dashboard portal at your convenience.\n"
                . "Dashboard Link : " . route('client.invoices.show', $invoice->id) . "\n\n"
                . "If you have any questions or require modifications, please contact our billing support office.";

            \Illuminate\Support\Facades\Mail::raw($bodyText, function ($m) use ($client, $subject) {
                $m->to($client->email)->subject($subject);
            });
            try { ActivityLog::log('Invoice Email Sent (Telegram)', 'Sent invoice statement ' . $invoice->invoice_number . ' to client ' . $client->name); } catch (\Throwable $e) {}
            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram invoice email failed: ' . $e->getMessage());
            return false;
        }
    }

    private function settingFieldLabels()
    {
        return [
            'address' => ['column' => 'company_address', 'label' => 'Office Address'],
            'phone' => ['column' => 'company_phone', 'label' => 'Phone Number'],
            'email' => ['column' => 'company_email', 'label' => 'Email Address'],
            'whatsapp' => ['column' => 'whatsapp_number', 'label' => 'WhatsApp Number'],
            'hours' => ['column' => null, 'label' => 'Business Hours'],
            'sitename' => ['column' => 'site_name', 'label' => 'Site Name'],
            'tagline' => ['column' => 'site_tag_line', 'label' => 'Site Tagline'],
        ];
    }

    private function currentSettingValue($field)
    {
        if ($field === 'address') {
            return GeneralSettings::getCompanyAddress();
        }
        if ($field === 'phone') {
            return GeneralSettings::getCompanyPhone();
        }
        if ($field === 'email') {
            return GeneralSettings::getCompanyEmail();
        }
        if ($field === 'whatsapp') {
            return GeneralSettings::getWhatsappNumber();
        }
        if ($field === 'hours') {
            try {
                $page = \App\Models\PageSettings::where('name', 'contact')->first();
                $section = $page ? $page->sections()->where('name', 'business_hour')->first() : null;
                if ($section) {
                    $one = trim((string)($section->line_one ?? ''));
                    $two = trim((string)($section->line_two ?? ''));
                    $combined = trim($one . ($two !== '' ? ' | ' . $two : ''));
                    if ($combined !== '') {
                        return $combined;
                    }
                }
            } catch (\Throwable $e) {}
            return 'Not set';
        }
        if ($field === 'sitename') {
            $gs = GeneralSettings::first();
            return $gs && !empty($gs->site_name) ? $gs->site_name : config('app.name', 'Your CPA Expert');
        }
        if ($field === 'tagline') {
            $gs = GeneralSettings::first();
            return $gs ? (string)($gs->site_tag_line ?? '') : '';
        }
        return '';
    }

    private function applySettingField($field, $value)
    {
        $labels = $this->settingFieldLabels();
        $value = trim((string)$value);
        if (!isset($labels[$field])) {
            return ['success' => false, 'message' => "⚠️ Unknown setting '{$field}'.\nUse: address, phone, email, whatsapp, hours, sitename or tagline."];
        }
        if ($value === '') {
            return ['success' => false, 'message' => "⚠️ Empty value — nothing changed.\nUsage: <code>/setsetting {$field} &lt;new value&gt;</code>"];
        }

        $column = $labels[$field]['column'];
        if ($column) {
            $gs = GeneralSettings::first() ?: new GeneralSettings;
            $gs->{$column} = $value;
            $gs->save();
        }

        $this->syncContactSections($field, $value);

        try { ActivityLog::log('Setting Updated (Telegram)', $labels[$field]['label'] . ' set to: ' . $value); } catch (\Throwable $e) {}

        return [
            'success' => true,
            'message' => "✅ <b>" . $labels[$field]['label'] . " updated!</b>\nNew value: <code>" . htmlspecialchars($value) . "</code>\n<i>Live now on the website contact page, header &amp; footer.</i>",
        ];
    }

    private function syncContactSections($field, $value)
    {
        try {
            $page = \App\Models\PageSettings::where('name', 'contact')->first();
            if (!$page) {
                return;
            }
            $section = function ($name) use ($page) {
                return $page->sections()->where('name', $name)->first();
            };

            if ($field === 'address') {
                $s = $section('contact_info');
                if ($s) {
                    $s->update(['line_one' => $value]);
                }
            } elseif ($field === 'phone') {
                $s = $section('contact_info');
                if ($s) {
                    $s->update(['line_two' => $value]);
                }
                $e = $section('email');
                if ($e) {
                    $e->update(['line_two' => $value]);
                }
            } elseif ($field === 'email') {
                $e = $section('email');
                if ($e) {
                    $e->update(['line_one' => $value]);
                }
            } elseif ($field === 'hours') {
                $s = $section('business_hour');
                if ($s) {
                    $lines = array_map('trim', explode('|', $value, 2));
                    $s->update([
                        'line_one' => $lines[0] ?? $value,
                        'line_two' => $lines[1] ?? '',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram syncContactSections failed: ' . $e->getMessage());
        }
    }

    private function answerCallbackQuery($callbackQueryId, $text)
    {
        $botToken = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $url = "https://api.telegram.org/bot{$botToken}/answerCallbackQuery";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => false,
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);
    }

    private function editMessageText($chatId, $messageId, $text)
    {
        $botToken = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $url = "https://api.telegram.org/bot{$botToken}/editMessageText";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);
    }

    private function sendForceReplyMessage($chatId, $text, $replyToMessageId = null)
    {
        $botToken = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $ch = curl_init($url);
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'reply_markup' => [
                'force_reply' => true,
                'selective' => false,
                'input_field_placeholder' => 'Type your reply message here...'
            ]
        ];
        if ($replyToMessageId) {
            $payload['reply_to_message_id'] = $replyToMessageId;
        }
        $jsonPayload = json_encode($payload);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Content-Length: ' . strlen($jsonPayload)]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);
    }
}
