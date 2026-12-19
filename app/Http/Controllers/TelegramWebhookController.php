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
use App\Models\StaffLedgerEntry;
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

        $chatId = config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID');

        return response()->json([
            'setup_status' => json_decode($res, true),
            'webhook_info' => json_decode($infoRes, true),
            'bound_url' => $webhookUrl,
            'config' => [
                'token_configured' => !empty($botToken),
                'chat_id_configured' => !empty($chatId),
                'chat_id' => $chatId ?: null,
            ],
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
                    $user = User::with(['clientCases', 'staffDetail'])->find($userId);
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
                        if ($user->staffDetail) {
                            $userKeyboard['inline_keyboard'][] = [
                                ['text' => '👩‍💼 Staff card', 'callback_data' => "staffcardcb:{$user->id}"],
                                ['text' => '💰 Staff balance', 'callback_data' => "staffbal:{$user->id}"],
                            ];
                        }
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
                } elseif (str_starts_with($callbackData, 'staffcardcb:')) {
                    $this->answerCallbackQuery($cq['id'], '👩‍💼 Loading staff card…');
                    $staffUser = User::with('staffDetail')->find(substr($callbackData, 12));
                    if ($staffUser) {
                        $this->sendStaffCard($staffUser, $chatId);
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Staff not found.');
                    }
                } elseif (str_starts_with($callbackData, 'stafflock:')) {
                    $lockUser = User::find(substr($callbackData, 10));
                    if ($lockUser) {
                        $lockMsg = $this->toggleStaffLock($lockUser, 'toggle');
                        $this->answerCallbackQuery($cq['id'], strip_tags($lockMsg));
                        $this->editMessageText($chatId, $messageId, $originalText . "\n\n" . nl2br(htmlspecialchars($lockMsg)) . " at " . now()->format('H:i:s'));
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Staff not found.');
                    }
                } elseif (str_starts_with($callbackData, 'staffeditmenu:')) {
                    $menuUser = User::with('staffDetail')->find(substr($callbackData, 14));
                    if ($menuUser) {
                        $this->answerCallbackQuery($cq['id'], '✏️ Pick a field to edit…');
                        $editFields = [
                            ['rate', '💰 Hourly Rate'], ['position', '💼 Position'],
                            ['hours', '⏱️ Hours Worked'], ['wages', '💵 Accumulated Wages'],
                            ['paid', '💳 Disbursed / Paid'], ['pending', '⏳ Pending Holds'],
                            ['adjustments', '📊 Net Adjustments'], ['balance', '💎 Claimable Balance'],
                            ['phone', '📞 Phone'], ['email', '📧 Email'],
                            ['payschedule', '🗓 Pay Schedule'], ['nextpaydate', '📅 Next Pay Date'],
                            ['staffid', '🎫 Staff ID'], ['name', '👤 Name'],
                            ['address', '🏠 Address'],
                        ];
                        $menuKb = ['inline_keyboard' => []];
                        foreach (array_chunk($editFields, 2) as $pair) {
                            $row = [];
                            foreach ($pair as $fieldPair) {
                                $row[] = ['text' => $fieldPair[1], 'callback_data' => "staffedit:{$menuUser->id}:{$fieldPair[0]}"];
                            }
                            $menuKb['inline_keyboard'][] = $row;
                        }
                        $menuKb['inline_keyboard'][] = [['text' => '↩️ Back to staff card', 'callback_data' => "staffcardcb:{$menuUser->id}"]];
                        GeneralSettings::sendTelegramNotification("✏️ <b>Edit " . htmlspecialchars($menuUser->name) . "</b> — tap a field, then reply with the new value. The bot shows the current value before you answer. /cancel stops.", $menuKb, $chatId);
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Staff not found.');
                    }
                } elseif (str_starts_with($callbackData, 'staffedit:')) {
                    $editParts = explode(':', $callbackData);
                    $editUserCb = User::with('staffDetail')->find($editParts[1] ?? 0);
                    $editFieldCb = $editParts[2] ?? '';
                    if ($editUserCb && $editFieldCb !== '') {
                        $this->answerCallbackQuery($cq['id'], '✏️ Reply with the new value…');
                        $currentVal = $this->staffFieldDisplayValue($editUserCb, $editFieldCb);
                        $this->startFlow($chatId, 'editstaff', ['value'], ['user_id' => $editUserCb->id, 'field' => $editFieldCb, 'staff_name' => $editUserCb->name, 'current' => $currentVal]);
                        GeneralSettings::sendTelegramNotification($this->flowStepPrompt('editstaff', 'value', ['field' => $editFieldCb, 'staff_name' => $editUserCb->name, 'current' => $currentVal]), null, $chatId);
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Staff/field not found.');
                    }
                } elseif (str_starts_with($callbackData, 'staffbal:')) {
                    $balUser = User::with('staffDetail')->find(substr($callbackData, 9));
                    if ($balUser) {
                        $this->answerCallbackQuery($cq['id'], '💰 Loading balance…');
                        $this->sendStaffBalanceMsg($balUser, $chatId);
                    } else {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Staff not found.');
                    }
                } elseif (str_starts_with($callbackData, 'staffpays:')) {
                    $paysUser = User::find(substr($callbackData, 10));
                    $this->answerCallbackQuery($cq['id'], '💳 Loading payouts…');
                    if (!$paysUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Staff not found.", null, $chatId);
                    } else {
                        $payoutsList = StaffPayoutRequest::where('user_id', $paysUser->id)->orderBy('id', 'desc')->take(6)->get();
                        if ($payoutsList->isEmpty()) {
                            GeneralSettings::sendTelegramNotification("💳 <b>No payouts found for " . htmlspecialchars($paysUser->name) . ".</b>\nUse <code>/paystaff</code> to pay them now.", null, $chatId);
                        } else {
                            foreach ($payoutsList as $sp) {
                                $spMsg = "💳 <b>Payout #{$sp->id}</b> — " . htmlspecialchars($paysUser->name) . "\n💰 <b>Amount:</b> $" . number_format($sp->amount, 2) . "\n📌 <b>Status:</b> " . ucfirst($sp->status ?? 'pending') . (!empty($sp->notes) ? "\n📝 " . htmlspecialchars(mb_substr($sp->notes, 0, 80)) : '');
                                $spKb = null;
                                if (($sp->status ?? '') === 'pending') {
                                    $spKb = ['inline_keyboard' => [[
                                        ['text' => '✅ Pay Now', 'callback_data' => "appr_pay:{$sp->id}"],
                                        ['text' => '❌ Reject', 'callback_data' => "rejc_pay:{$sp->id}"],
                                    ]]];
                                }
                                GeneralSettings::sendTelegramNotification($spMsg, $spKb, $chatId);
                            }
                        }
                    }
                } elseif (str_starts_with($callbackData, 'stafftasks:')) {
                    $tasksUser = User::find(substr($callbackData, 11));
                    $this->answerCallbackQuery($cq['id'], '📋 Loading tasks…');
                    if (!$tasksUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Staff not found.", null, $chatId);
                    } else {
                        $tasksList = StaffTask::where('staff_user_id', $tasksUser->id)->orderBy('id', 'desc')->take(6)->get();
                        if ($tasksList->isEmpty()) {
                            GeneralSettings::sendTelegramNotification("📋 <b>No tasks for " . htmlspecialchars($tasksUser->name) . " yet.</b>\nUse <code>/addtask</code> to assign one.", null, $chatId);
                        } else {
                            $tasksMsg = "📋 <b>Tasks — " . htmlspecialchars($tasksUser->name) . "</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                            $tasksKb = ['inline_keyboard' => []];
                            foreach ($tasksList as $st) {
                                $tasksMsg .= "• <b>#{$st->id}</b> " . htmlspecialchars(mb_substr($st->title ?: 'Task', 0, 60)) . " [" . strtoupper($st->status ?? '') . "]\n";
                                if (in_array($st->status ?? '', ['review', 'pending'], true)) {
                                    $tasksKb['inline_keyboard'][] = [
                                        ['text' => "✅ Approve task #{$st->id}", 'callback_data' => "appr_tsk:{$st->id}"],
                                        ['text' => "⚠️ Revise #{$st->id}", 'callback_data' => "rejc_tsk:{$st->id}"],
                                    ];
                                }
                            }
                            GeneralSettings::sendTelegramNotification($tasksMsg, empty($tasksKb['inline_keyboard']) ? null : $tasksKb, $chatId);
                        }
                    }
                } elseif (str_starts_with($callbackData, 'staffdel:')) {
                    $delUser = User::find(substr($callbackData, 9));
                    if (!$delUser) {
                        $this->answerCallbackQuery($cq['id'], '⚠️ Staff not found.');
                    } elseif (!$delUser->hasRole('staff')) {
                        $this->answerCallbackQuery($cq['id'], '⚠️ This user is not a staff member.');
                    } else {
                        $this->answerCallbackQuery($cq['id'], '🗑 Delete confirmation below:');
                        $this->startFlow($chatId, 'confirmdelete', ['confirm'], ['user_id' => $delUser->id, 'kind' => 'staff', 'label' => $delUser->name]);
                        GeneralSettings::sendTelegramNotification("🗑 <b>Delete staff account: " . htmlspecialchars($delUser->name) . "?</b>\nThis permanently removes the account, staff detail record and login access. It cannot be undone.\n\n👉 Reply with <code>DELETE</code> to confirm, or /cancel to stop.", null, $chatId);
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
                             . "<b>/staffbalance &lt;id/email/name&gt;</b> — Staff wage ledger &amp; claimable balance\n\n"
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
                             . "👩‍💼 <b>STAFF MANAGEMENT</b>\n"
                             . "<b>/addstaff</b> — Guided wizard: name → email → phone → preferred Staff ID → position → hourly rate → pay schedule → password (<code>auto</code> emails secure temp credentials)\n"
                             . "<b>/staffcard &lt;STF-id, user id, email or name&gt;</b> — Staff card: pay info, status, balance + Suspend / Balance / Payouts / Tasks / Delete buttons\n"
                             . "<b>/suspendstaff &lt;ref&gt;</b> — Suspend or reactivate a staff login (toggle)\n"
                             . "<b>/closestaff &lt;ref&gt;</b> — Close account (lock login + mark record inactive) • <b>/reopenstaff &lt;ref&gt;</b> — reopen it\n"
                             . "<b>/editstaff &lt;ref&gt; &lt;position|rate|staffid|payschedule|nextpaydate|phone|name|email|address|hours|wages|paid|pending|adjustments|balance&gt; [value]</b> — Edit any staff field incl. wage totals (hours, wages, paid, pending holds, net adjustments, claimable balance set exact totals; omit value = bot asks with current value shown). Or open a staff card → ✏️ Edit info…\n"
                             . "<b>/setrate &lt;ref&gt; &lt;amount&gt;</b> — Quick hourly-rate change\n"
                             . "<b>/deletestaff &lt;ref&gt;</b> — Delete staff account (bot asks you to type DELETE to confirm)\n"
                             . "<b>/stafftasks &lt;ref&gt;</b> — That staff member's tasks (1-tap approve/revise)\n"
                             . "<b>/forceclockout &lt;ref&gt;</b> — End their open shift right now\n"
                             . "<b>/staffledger &lt;ref&gt;</b> — Ledger entries + outstanding bonus/reimbursement/debt\n\n"
                             . "💵 <b>PAYOUTS &amp; LEDGER</b>\n"
                             . "<b>/payoutcard &lt;id&gt;</b> — Payout detail with Pay Now / Reject buttons\n"
                             . "<b>/paystaff &lt;ref&gt; &lt;amount&gt; [notes]</b> — Pay a staff member right now (creates + pays in one step; or type /paystaff alone for the guided wizard)\n"
                             . "<b>/adjustbalance &lt;ref&gt; &lt;bonus|debt|reimbursement&gt; &lt;amount&gt; &lt;description&gt;</b> — Add a ledger adjustment (or guided wizard; asks how much is already paid)\n"
                             . "<b>/payledger &lt;entry_id&gt; [amount]</b> — Record a payment against a ledger entry (omit amount = bot asks)\n\n"
                             . "👥 <b>ACCOUNTS</b>\n"
                             . "<b>/addclient</b> — Guided wizard: create a client account (auto password emails temp credentials)\n"
                             . "<b>/deleteuser &lt;id/email&gt;</b> — Delete a non-admin account (type DELETE to confirm; admins are protected)\n\n"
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
                    if ($user->staffDetail) {
                        $keyboard['inline_keyboard'][] = [['text' => '👩‍💼 Staff card', 'callback_data' => "staffcardcb:{$user->id}"]];
                    }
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
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/staffbalance &lt;user_id, email or name&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $sUser = $this->resolveUserRef($target);
                    if (!$sUser) {
                        GeneralSettings::sendTelegramNotification("❌ Staff member not found for '{$target}'.", null, $targetChatId);
                        return;
                    }
                    $sUser->load('staffDetail');
                    $this->sendStaffBalanceMsg($sUser, $targetChatId);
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
                        $staffUser = $this->resolveStaffRef($staffRef);
                        if (!$staffUser || !$staffUser->hasRole('staff')) {
                            GeneralSettings::sendTelegramNotification("❌ '{$staffRef}' is not a staff member. Use a staff ID (STF-...), staff email or staff name.", null, $targetChatId);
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

                case '/addstaff':
                    $prefillName = trim($parts[1] ?? '');
                    if ($prefillName) {
                        $this->startFlow($targetChatId, 'addstaff', ['email', 'phone', 'staffid', 'position', 'rate', 'payschedule', 'password'], ['name' => $prefillName]);
                        GeneralSettings::sendTelegramNotification("👩‍💼 <b>New Staff Account at " . htmlspecialchars($prefillName) . "</b>\n" . $this->flowStepPrompt('addstaff', 'email', []), null, $targetChatId);
                    } else {
                        $this->startFlow($targetChatId, 'addstaff', ['name', 'email', 'phone', 'staffid', 'position', 'rate', 'payschedule', 'password'], []);
                        GeneralSettings::sendTelegramNotification($this->flowStepPrompt('addstaff', 'name', []), null, $targetChatId);
                    }
                    break;

                case '/addclient':
                    $this->startFlow($targetChatId, 'addclient', ['name', 'email', 'phone', 'address', 'password'], []);
                    GeneralSettings::sendTelegramNotification($this->flowStepPrompt('addclient', 'name', []), null, $targetChatId);
                    break;

                case '/staffcard':
                    $ref = trim($parts[1] ?? '');
                    if (!$ref) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/staffcard &lt;staff_id, user id, email or name&gt;</code>\n<i>Example:</i> <code>/staffcard STF-JANE01</code>", null, $targetChatId);
                        return;
                    }
                    $staffUser = $this->resolveStaffRef($ref);
                    if (!$staffUser) {
                        GeneralSettings::sendTelegramNotification("❌ Staff member not found for '{$ref}'. Only staff accounts have staff cards — try /user for clients.", null, $targetChatId);
                        return;
                    }
                    $this->sendStaffCard($staffUser, $targetChatId);
                    break;

                case '/suspendstaff':
                    $ref = trim($parts[1] ?? '');
                    $staffUser = $ref ? $this->resolveStaffRef($ref) : null;
                    if (!$staffUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/suspendstaff &lt;staff_id, id or email&gt;</code> — toggles suspend / activate.", null, $targetChatId);
                        return;
                    }
                    GeneralSettings::sendTelegramNotification($this->toggleStaffLock($staffUser, 'toggle'), null, $targetChatId);
                    break;

                case '/unsuspendstaff':
                case '/reopenstaff':
                    $ref = trim($parts[1] ?? '');
                    $staffUser = $ref ? $this->resolveStaffRef($ref) : null;
                    if (!$staffUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/reopenstaff &lt;staff_id, id or email&gt;</code>", null, $targetChatId);
                        return;
                    }
                    GeneralSettings::sendTelegramNotification($this->toggleStaffLock($staffUser, 'unlock'), null, $targetChatId);
                    break;

                case '/closestaff':
                    $ref = trim($parts[1] ?? '');
                    $staffUser = $ref ? $this->resolveStaffRef($ref) : null;
                    if (!$staffUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/closestaff &lt;staff_id, id or email&gt;</code> — locks the account and marks the staff record inactive.", null, $targetChatId);
                        return;
                    }
                    GeneralSettings::sendTelegramNotification($this->toggleStaffLock($staffUser, 'close'), null, $targetChatId);
                    break;

                case '/editstaff':
                    $ref = trim($parts[1] ?? '');
                    $restText = trim($parts[2] ?? '');
                    $restParts = $restText !== '' ? explode(' ', $restText, 2) : [];
                    $field = strtolower(trim($restParts[0] ?? ''));
                    $value = trim($restParts[1] ?? '');
                    $staffUser = $ref ? $this->resolveStaffRef($ref) : null;
                    if (!$staffUser || $field === '') {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/editstaff &lt;staff ref&gt; &lt;position|rate|staffid|payschedule|nextpaydate|phone|name|email|address|hours|wages|paid|pending|adjustments|balance&gt; [value]</code>\n<i>Example:</i> <code>/editstaff STF-JANE01 rate 40</code>\nOmit the value and the bot will ask you for it. Wages fields (hours, wages, paid, pending, adjustments, balance) set that exact total.", null, $targetChatId);
                        return;
                    }
                    if ($value === '') {
                        $currentVal = $this->staffFieldDisplayValue($staffUser, $field);
                        $this->startFlow($targetChatId, 'editstaff', ['value'], ['user_id' => $staffUser->id, 'field' => $field, 'staff_name' => $staffUser->name, 'current' => $currentVal]);
                        GeneralSettings::sendTelegramNotification($this->flowStepPrompt('editstaff', 'value', ['field' => $field, 'staff_name' => $staffUser->name, 'current' => $currentVal]), null, $targetChatId);
                    } else {
                        $res = $this->applyStaffField($staffUser, $field, $value);
                        GeneralSettings::sendTelegramNotification($res['message'], null, $targetChatId);
                    }
                    break;

                case '/setrate':
                    $ref = trim($parts[1] ?? '');
                    $rateValue = trim($parts[2] ?? '');
                    $staffUser = $ref ? $this->resolveStaffRef($ref) : null;
                    if (!$staffUser || $rateValue === '') {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/setrate &lt;staff ref&gt; &lt;hourly rate&gt;</code>\n<i>Example:</i> <code>/setrate STF-JANE01 42.50</code>", null, $targetChatId);
                        return;
                    }
                    $res = $this->applyStaffField($staffUser, 'rate', $rateValue);
                    GeneralSettings::sendTelegramNotification($res['message'], null, $targetChatId);
                    break;

                case '/deletestaff':
                    $ref = trim($parts[1] ?? '');
                    $staffUser = $ref ? $this->resolveStaffRef($ref) : null;
                    if (!$staffUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/deletestaff &lt;staff_id, id or email&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $this->startFlow($targetChatId, 'confirmdelete', ['confirm'], ['user_id' => $staffUser->id, 'kind' => 'staff', 'label' => $staffUser->name]);
                    GeneralSettings::sendTelegramNotification($this->flowStepPrompt('confirmdelete', 'confirm', ['label' => $staffUser->name]), null, $targetChatId);
                    break;

                case '/deleteuser':
                    $ref = trim($parts[1] ?? '');
                    $delTarget = $ref ? $this->resolveUserRef($ref) : null;
                    if (!$delTarget) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/deleteuser &lt;id/email/name&gt;</code>", null, $targetChatId);
                        return;
                    }
                    if ($delTarget->hasRole('admin')) {
                        GeneralSettings::sendTelegramNotification("🛡️ <b>Admin accounts cannot be deleted via Telegram.</b>", null, $targetChatId);
                        return;
                    }
                    $this->startFlow($targetChatId, 'confirmdelete', ['confirm'], ['user_id' => $delTarget->id, 'kind' => 'user', 'label' => $delTarget->name]);
                    GeneralSettings::sendTelegramNotification($this->flowStepPrompt('confirmdelete', 'confirm', ['label' => $delTarget->name]), null, $targetChatId);
                    break;

                case '/adjustbalance':
                    $ref = trim($parts[1] ?? '');
                    $restText = trim($parts[2] ?? '');
                    $restParts = $restText !== '' ? explode(' ', $restText, 3) : [];
                    $adjType = strtolower(trim($restParts[0] ?? ''));
                    $adjAmount = trim($restParts[1] ?? '');
                    $adjDesc = trim($restParts[2] ?? '');
                    $adjUser = $ref ? $this->resolveStaffRef($ref) : null;

                    if ($adjUser && in_array($adjType, ['bonus', 'debt', 'reimbursement'], true) && is_numeric(str_replace(['$', ','], '', $adjAmount)) && floatval(str_replace(['$', ','], '', $adjAmount)) > 0 && $adjDesc !== '') {
                        $adjAmtF = floatval(str_replace(['$', ','], '', $adjAmount));
                        $entry = StaffLedgerEntry::create([
                            'user_id' => $adjUser->id,
                            'type' => $adjType,
                            'amount' => $adjAmtF,
                            'paid_amount' => 0,
                            'status' => 'approved',
                            'description' => $adjDesc,
                            'entry_date' => now()->toDateString(),
                            'created_by' => 'admin',
                        ]);
                        $this->recalcStaffLedger($adjUser);
                        try { ActivityLog::log('Ledger Adjustment (Telegram)', ucfirst($adjType) . ' $' . number_format($adjAmtF, 2) . ' for ' . $adjUser->name); } catch (\Throwable $e) {}
                        GeneralSettings::sendTelegramNotification("✅ <b>Ledger entry #{$entry->id} added</b> for <b>" . htmlspecialchars($adjUser->name) . "</b>: " . ucfirst($adjType) . " <b>$" . number_format($adjAmtF, 2) . "</b> [Approved].\n📝 <i>" . htmlspecialchars($adjDesc) . "</i>", null, $targetChatId);
                    } else {
                        $flowSteps = [];
                        $flowData = [];
                        if ($adjUser) {
                            $flowData['staff_user_id'] = $adjUser->id;
                        } else {
                            $flowSteps[] = 'staff';
                        }
                        if (in_array($adjType, ['bonus', 'debt', 'reimbursement'], true)) {
                            $flowData['type'] = $adjType;
                        } else {
                            $flowSteps[] = 'type';
                        }
                        if ($adjAmount !== '' && is_numeric(str_replace(['$', ','], '', $adjAmount))) {
                            $flowData['amount'] = $adjAmount;
                        } else {
                            $flowSteps[] = 'amount';
                        }
                        if ($adjDesc !== '') {
                            $flowData['description'] = $adjDesc;
                        } else {
                            $flowSteps[] = 'description';
                        }
                        $flowSteps[] = 'paid';
                        $this->startFlow($targetChatId, 'adjustbalance', $flowSteps, $flowData);
                        $firstStep = $flowSteps[0] ?? 'staff';
                        $intro = $adjUser ? "💵 <b>Ledger Adjustment for " . htmlspecialchars($adjUser->name) . "</b>\n" : '';
                        GeneralSettings::sendTelegramNotification($intro . $this->flowStepPrompt('adjustbalance', $firstStep, $flowData), null, $targetChatId);
                    }
                    break;

                case '/staffledger':
                    $ref = trim($parts[1] ?? '');
                    $staffUser = $ref ? $this->resolveStaffRef($ref) : null;
                    if (!$staffUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/staffledger &lt;staff_id, id or email&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $entries = StaffLedgerEntry::where('user_id', $staffUser->id)->orderBy('id', 'desc')->take(8)->get();
                    $ledgerMsg = "💵 <b>Ledger — " . htmlspecialchars($staffUser->name) . "</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    if ($entries->isEmpty()) {
                        $ledgerMsg .= "No ledger entries yet. Use <code>/adjustbalance</code> to add one.\n";
                    } else {
                        foreach ($entries as $en) {
                            $ledgerMsg .= "• <b>#" . $en->id . "</b> " . htmlspecialchars($en->type) . " $" . number_format($en->amount, 2)
                                        . " [Paid $" . number_format(floatval($en->paid_amount ?? 0), 2) . " • " . ucfirst($en->status ?? '') . "]\n";
                            if (!empty($en->description)) {
                                $ledgerMsg .= "  └ <i>" . htmlspecialchars(mb_substr($en->description, 0, 90)) . "</i>\n";
                            }
                        }
                    }
                    $detailNow = $staffUser->staffDetail;
                    if ($detailNow) {
                        $ledgerMsg .= "\n💎 Outstanding — Bonus: $" . number_format(floatval($detailNow->bonus ?? 0), 2)
                                    . " • Reimbursement: $" . number_format(floatval($detailNow->reimbursement ?? 0), 2)
                                    . " • Debt: $" . number_format(floatval($detailNow->debt ?? 0), 2)
                                    . "\n<i>Record a payment: /payledger &lt;entry_id&gt; [amount]</i>";
                    }
                    GeneralSettings::sendTelegramNotification($ledgerMsg, null, $targetChatId);
                    break;

                case '/payledger':
                    $entryId = trim($parts[1] ?? '');
                    $payAmountText = trim($parts[2] ?? '');
                    $ledgerEntry = $entryId ? StaffLedgerEntry::find(intval($entryId)) : null;
                    if (!$ledgerEntry) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/payledger &lt;entry_id&gt; [amount]</code>\nFind entry IDs with <code>/staffledger &lt;ref&gt;</code>.", null, $targetChatId);
                        return;
                    }
                    if ($payAmountText !== '' && is_numeric(str_replace(['$', ','], '', $payAmountText))) {
                        GeneralSettings::sendTelegramNotification($this->applyLedgerPayment($ledgerEntry, floatval(str_replace(['$', ','], '', $payAmountText))), null, $targetChatId);
                    } else {
                        $remainingNow = floatval($ledgerEntry->amount - $ledgerEntry->paid_amount);
                        $this->startFlow($targetChatId, 'payledger', ['amount'], ['entry_id' => $ledgerEntry->id]);
                        GeneralSettings::sendTelegramNotification("💵 <b>Pay ledger entry #{$ledgerEntry->id}</b> (" . htmlspecialchars($ledgerEntry->type) . " $" . number_format($ledgerEntry->amount, 2) . ")\nRemaining balance: <b>$" . number_format($remainingNow, 2) . "</b>\n" . $this->flowStepPrompt('payledger', 'amount', []), null, $targetChatId);
                    }
                    break;

                case '/payoutcard':
                    $ref = trim($parts[1] ?? '');
                    $payoutReq = $ref ? StaffPayoutRequest::with('user')->find($ref) : null;
                    if (!$payoutReq) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/payoutcard &lt;payout_id&gt;</code> — IDs are on the /payouts list.", null, $targetChatId);
                        return;
                    }
                    $payoutMsg = "💳 <b>Payout Request #{$payoutReq->id}</b>\n"
                               . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                               . "👤 <b>Staff:</b> " . htmlspecialchars($payoutReq->user->name ?? 'Staff') . "\n"
                               . "💰 <b>Amount:</b> $" . number_format($payoutReq->amount, 2) . "\n"
                               . "📌 <b>Status:</b> " . ucfirst($payoutReq->status ?? 'pending') . "\n"
                               . (!empty($payoutReq->notes) ? "📝 <b>Notes:</b> " . htmlspecialchars(mb_substr($payoutReq->notes, 0, 120)) . "\n" : "")
                               . "📅 <b>Requested:</b> " . ($payoutReq->created_at ? $payoutReq->created_at->format('M d, Y H:i') : '—') . "\n";
                    $payoutKb = null;
                    if (($payoutReq->status ?? '') === 'pending') {
                        $payoutKb = ['inline_keyboard' => [[
                            ['text' => '✅ Pay Now', 'callback_data' => "appr_pay:{$payoutReq->id}"],
                            ['text' => '❌ Reject', 'callback_data' => "rejc_pay:{$payoutReq->id}"],
                        ]]];
                    }
                    GeneralSettings::sendTelegramNotification($payoutMsg, $payoutKb, $targetChatId);
                    break;

                case '/paystaff':
                    $ref = trim($parts[1] ?? '');
                    $restText = trim($parts[2] ?? '');
                    $restParts = $restText !== '' ? explode(' ', $restText, 2) : [];
                    $payAmountText = trim($restParts[0] ?? '');
                    $payNotes = trim($restParts[1] ?? '');
                    $payUser = $ref ? $this->resolveStaffRef($ref) : null;
                    $cleanPayAmt = str_replace(['$', ','], '', $payAmountText);
                    if ($payUser && $payAmountText !== '' && is_numeric($cleanPayAmt) && floatval($cleanPayAmt) > 0) {
                        $payResult = $this->payStaffNow($payUser, floatval($cleanPayAmt), $payNotes);
                        GeneralSettings::sendTelegramNotification(($payResult['success'] ? '✅ ' : '⚠️ ') . $payResult['message'] . ($payResult['success'] ? "\n👤 Paid to <b>" . htmlspecialchars($payUser->name) . "</b>." : ''), null, $targetChatId);
                    } else {
                        $flowSteps = [];
                        $flowData = [];
                        if ($payUser) {
                            $flowData['staff_user_id'] = $payUser->id;
                        } else {
                            $flowSteps[] = 'staff';
                        }
                        if ($payAmountText !== '' && is_numeric($cleanPayAmt) && floatval($cleanPayAmt) > 0) {
                            $flowData['amount'] = $payAmountText;
                        } else {
                            $flowSteps[] = 'amount';
                        }
                        $flowSteps[] = 'notes';
                        $this->startFlow($targetChatId, 'paystaff', $flowSteps, $flowData);
                        $firstStep = $flowSteps[0] ?? 'staff';
                        $intro = $payUser ? "💳 <b>Pay " . htmlspecialchars($payUser->name) . " now</b>\n" : '';
                        GeneralSettings::sendTelegramNotification($intro . $this->flowStepPrompt('paystaff', $firstStep, $flowData), null, $targetChatId);
                    }
                    break;

                case '/forceclockout':
                    $ref = trim($parts[1] ?? '');
                    $clockUser = $ref ? $this->resolveStaffRef($ref) : null;
                    $clockUserFallback = (!$clockUser && $ref) ? $this->resolveUserRef($ref) : null;
                    $clockUser = $clockUser ?: $clockUserFallback;
                    if (!$clockUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/forceclockout &lt;staff ref&gt;</code> — ends their currently open shift.", null, $targetChatId);
                        return;
                    }
                    $openLog = StaffTimeLog::where('user_id', $clockUser->id)->whereNull('clocked_out_at')->orderBy('clocked_in_at', 'desc')->first();
                    if (!$openLog) {
                        GeneralSettings::sendTelegramNotification("⏱️ <b>" . htmlspecialchars($clockUser->name) . " has no open shift.</b> They are already clocked out.", null, $targetChatId);
                        return;
                    }
                    $openLog->clocked_out_at = now();
                    $openLog->duration_seconds = intval($openLog->clocked_in_at->diffInSeconds(now()));
                    $openLog->save();
                    $minsWorked = intval($openLog->clocked_in_at->diffInMinutes(now()));
                    try { ActivityLog::log('Staff Force Clock-Out (Telegram)', $clockUser->name . ' shift ended by admin (' . $minsWorked . ' mins)'); } catch (\Throwable $e) {}
                    GeneralSettings::sendTelegramNotification("⏱️ <b>Shift ended for " . htmlspecialchars($clockUser->name) . ".</b>\nClocked in " . $openLog->clocked_in_at->format('M d, H:i') . " → worked <b>" . floor($minsWorked / 60) . "h " . ($minsWorked % 60) . "m</b>.", null, $targetChatId);
                    break;

                case '/stafftasks':
                    $ref = trim($parts[1] ?? '');
                    $tasksUser = $ref ? $this->resolveUserRef($ref) : null;
                    if (!$tasksUser) {
                        GeneralSettings::sendTelegramNotification("⚠️ Usage: <code>/stafftasks &lt;staff ref&gt;</code>", null, $targetChatId);
                        return;
                    }
                    $staffTasksList = StaffTask::where('staff_user_id', $tasksUser->id)->orderBy('id', 'desc')->take(6)->get();
                    if ($staffTasksList->isEmpty()) {
                        GeneralSettings::sendTelegramNotification("📋 <b>No tasks for " . htmlspecialchars($tasksUser->name) . " yet.</b>\nUse <code>/addtask</code> to assign one.", null, $targetChatId);
                        return;
                    }
                    $staffTasksMsg = "📋 <b>Tasks — " . htmlspecialchars($tasksUser->name) . "</b>\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    $staffTasksKb = ['inline_keyboard' => []];
                    foreach ($staffTasksList as $sta) {
                        $staffTasksMsg .= "• <b>#{$sta->id}</b> " . htmlspecialchars(mb_substr($sta->title ?: 'Task', 0, 60)) . " [" . strtoupper($sta->status ?? '') . "]" . (!empty($sta->due_date) ? " due " . date('M d', strtotime($sta->due_date)) : '') . "\n";
                        if (in_array($sta->status ?? '', ['review', 'pending'], true)) {
                            $staffTasksKb['inline_keyboard'][] = [
                                ['text' => "✅ Approve task #{$sta->id}", 'callback_data' => "appr_tsk:{$sta->id}"],
                                ['text' => "⚠️ Revise #{$sta->id}", 'callback_data' => "rejc_tsk:{$sta->id}"],
                            ];
                        }
                    }
                    GeneralSettings::sendTelegramNotification($staffTasksMsg, empty($staffTasksKb['inline_keyboard']) ? null : $staffTasksKb, $targetChatId);
                    break;

                case '/ping':
                    GeneralSettings::sendTelegramNotification("🏓 <b>Pong!</b> Bot is online and receiving commands.\n🕒 Server time: " . now()->format('Y-m-d H:i:s') . "\nType <b>/help</b> for the full manual (long messages now arrive in parts).", null, $targetChatId);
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

        $extraPrompts = [
            'addstaff' => [
                'name' => "👩‍💼 <b>New Staff Account — Full name?</b>\nReply with their full name, e.g. <code>Jane Smith</code>\n/cancel to stop anytime.",
                'email' => "👩‍💼 <b>Staff email?</b>\nReply with their login email address.",
                'phone' => "👩‍💼 <b>Staff phone?</b>\nReply with phone number, or <code>skip</code>.",
                'staffid' => "👩‍💼 <b>Preferred Staff ID?</b>\nReply with a custom ID like <code>STF-JANE01</code>, or <code>skip</code> to auto-generate one.",
                'position' => "👩‍💼 <b>Position / job title?</b>\nReply like <code>Tax Associate</code>, <code>Paralegal</code>, <code>Bookkeeper</code>… or <code>skip</code>.",
                'rate' => "👩‍💼 <b>Hourly rate ($)?</b>\nReply like <code>35</code> or <code>35.50</code>, or <code>skip</code> for $0.",
                'payschedule' => "👩‍💼 <b>Pay schedule?</b>\nReply: <code>weekly</code>, <code>bi-weekly</code>, <code>semi-monthly</code>, <code>monthly</code> or <code>quarterly</code> — or <code>skip</code> (= bi-weekly).",
                'password' => "👩‍💼 <b>Login password?</b>\nReply <code>auto</code> to generate a secure temporary password and email it to them, or type a custom password (8+ characters).",
            ],
            'addclient' => [
                'name' => "👤 <b>New Client Account — Full name?</b>\nReply with their full name.\n/cancel to stop anytime.",
                'email' => "👤 <b>Client email?</b>\nReply with their login email address.",
                'phone' => "👤 <b>Client phone?</b>\nReply with phone number, or <code>skip</code>.",
                'address' => "👤 <b>Client address?</b>\nReply with address, or <code>skip</code>.",
                'password' => "👤 <b>Login password?</b>\nReply <code>auto</code> to generate a secure temporary password and email it to them, or type a custom password (8+ characters).",
            ],
            'adjustbalance' => [
                'staff' => "💵 <b>Ledger Adjustment — Which staff member?</b>\nReply with staff ID, user ID, email, or name.",
                'type' => "💵 <b>Adjustment type?</b>\nReply: <code>bonus</code>, <code>debt</code> or <code>reimbursement</code>.",
                'amount' => "💵 <b>Amount ($)?</b>\nReply with the amount, e.g. <code>500</code>",
                'description' => "💵 <b>Description?</b>\nReply with a short description, e.g. <code>Performance bonus Dec</code> (or <code>skip</code>).",
                'paid' => "💵 <b>Amount already paid?</b>\nReply with amount paid so far, or <code>skip</code> (= $0, stays Approved).",
            ],
            'paystaff' => [
                'staff' => "💳 <b>Pay Staff — Who?</b>\nReply with staff ID, user ID, email, or name.",
                'amount' => "💳 <b>Amount ($)?</b>\nReply with the amount to pay now, e.g. <code>1500</code>",
                'notes' => "💳 <b>Notes?</b>\nReply with a short note, or <code>skip</code>.",
            ],
            'payledger' => [
                'amount' => "💵 <b>Payment amount ($)?</b>\nReply with the amount to record against this ledger entry.",
            ],
            'editstaff' => [
                'value' => "✏️ Reply with the new value for <b>" . htmlspecialchars($data['field'] ?? 'field') . "</b>\nCurrent staff: <b>" . htmlspecialchars($data['staff_name'] ?? '') . "</b>" . (!empty($data['current']) ? "\nCurrent value: <code>" . htmlspecialchars((string)$data['current']) . "</code>" : "") . " (or /cancel to stop):",
            ],
            'confirmdelete' => [
                'confirm' => "🗑 <b>Delete " . htmlspecialchars($data['label'] ?? 'account') . "?</b>\nThis permanently removes the account and cannot be undone.\n\n👉 Reply with <code>DELETE</code> to confirm, or /cancel to stop.",
            ],
        ];

        return $extraPrompts[$name][$step] ?? $prompts[$name][$step] ?? "👉 Reply with your answer (or /cancel to stop):";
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
                $staff = $this->resolveStaffRef($text);
                if (!$staff || !$staff->hasRole('staff')) {
                    $retry = "❌ '{$text}' is not a staff member. Reply with a staff ID (STF-...), staff email or staff name.";
                } else {
                    $flow['data']['staff_id'] = $staff->id;
                }
            } elseif ($flow['name'] === 'addtask' && $stepName === 'due' && !$isSkip) {
                if (!strtotime($text)) {
                    $retry = "❌ Couldn't read that date. Reply like <code>2026-12-20</code>, or <code>skip</code>.";
                }
            } elseif (($flow['name'] === 'addstaff' || $flow['name'] === 'addclient') && $stepName === 'email') {
                if (!filter_var($text, FILTER_VALIDATE_EMAIL)) {
                    $retry = "❌ '{$text}' doesn't look like a valid email. Reply with a proper email address.";
                } elseif (User::where('email', $text)->exists()) {
                    $retry = "❌ An account with email '{$text}' already exists. Reply with a different email, or /cancel.";
                }
            } elseif ($flow['name'] === 'addstaff' && $stepName === 'staffid' && !$isSkip) {
                $preferredId = strtoupper(trim($text));
                if (!preg_match('/^[A-Z0-9\-]{3,20}$/', $preferredId)) {
                    $retry = "❌ Staff ID must be 3–20 characters (letters, numbers, dashes), e.g. <code>STF-JANE01</code>. Or reply <code>skip</code>.";
                } elseif (StaffDetail::where('staff_id', $preferredId)->exists()) {
                    $retry = "❌ Staff ID '{$preferredId}' is already taken. Reply with a different ID, or <code>skip</code> to auto-generate.";
                }
            } elseif ($flow['name'] === 'addstaff' && $stepName === 'rate' && !$isSkip) {
                $cleanRate = str_replace(['$', ','], '', $text);
                if (!is_numeric($cleanRate) || floatval($cleanRate) < 0) {
                    $retry = "❌ '{$text}' is not a valid rate. Reply like <code>35</code> or <code>35.50</code>, or <code>skip</code>.";
                }
            } elseif ($flow['name'] === 'addstaff' && $stepName === 'payschedule' && !$isSkip) {
                if (!in_array(strtolower(trim($text)), ['weekly', 'bi-weekly', 'monthly', 'semi-monthly', 'quarterly'], true)) {
                    $retry = "❌ Invalid pay schedule. Reply: <code>weekly</code>, <code>bi-weekly</code>, <code>semi-monthly</code>, <code>monthly</code> or <code>quarterly</code> — or <code>skip</code>.";
                }
            } elseif (($flow['name'] === 'addstaff' || $flow['name'] === 'addclient') && $stepName === 'password') {
                if (strtolower($text) !== 'auto' && strlen($text) < 8) {
                    $retry = "❌ Password must be at least 8 characters — or reply <code>auto</code> to generate + email a secure temporary one.";
                }
            } elseif ($flow['name'] === 'adjustbalance' && $stepName === 'staff') {
                $adjStaff = $this->resolveStaffRef($text);
                if (!$adjStaff) {
                    $retry = "❌ Staff member not found for '{$text}'. Reply with Staff ID, user ID, email or name.";
                } else {
                    $flow['data']['staff_user_id'] = $adjStaff->id;
                }
            } elseif ($flow['name'] === 'adjustbalance' && $stepName === 'type') {
                if (!in_array(strtolower(trim($text)), ['bonus', 'debt', 'reimbursement'], true)) {
                    $retry = "❌ Invalid type. Reply: <code>bonus</code>, <code>debt</code> or <code>reimbursement</code>.";
                }
            } elseif ($flow['name'] === 'adjustbalance' && $stepName === 'amount') {
                $cleanAdj = str_replace(['$', ','], '', $text);
                if (!is_numeric($cleanAdj) || floatval($cleanAdj) <= 0) {
                    $retry = "❌ '{$text}' is not a valid amount. Reply with a number like <code>500</code>.";
                }
            } elseif ($flow['name'] === 'adjustbalance' && $stepName === 'paid' && !$isSkip) {
                $cleanPaid = str_replace(['$', ','], '', $text);
                $adjAmount = floatval(str_replace(['$', ','], '', (string)($flow['data']['amount'] ?? 0)));
                if (!is_numeric($cleanPaid) || floatval($cleanPaid) < 0 || floatval($cleanPaid) > $adjAmount) {
                    $retry = "❌ Paid amount must be a number between 0 and the entry amount ($" . number_format($adjAmount, 2) . "), or <code>skip</code>.";
                }
            } elseif ($flow['name'] === 'paystaff' && $stepName === 'staff') {
                $payStaffUser = $this->resolveStaffRef($text);
                if (!$payStaffUser) {
                    $retry = "❌ Staff member not found for '{$text}'. Reply with Staff ID, user ID, email or name.";
                } else {
                    $flow['data']['staff_user_id'] = $payStaffUser->id;
                }
            } elseif ($flow['name'] === 'paystaff' && $stepName === 'amount') {
                $cleanPay = str_replace(['$', ','], '', $text);
                if (!is_numeric($cleanPay) || floatval($cleanPay) <= 0) {
                    $retry = "❌ '{$text}' is not a valid amount. Reply with a number like <code>1500</code>.";
                }
            } elseif ($flow['name'] === 'payledger' && $stepName === 'amount') {
                $cleanPayLedger = str_replace(['$', ','], '', $text);
                $ledgerEntry = StaffLedgerEntry::find($flow['data']['entry_id'] ?? 0);
                $remaining = $ledgerEntry ? floatval($ledgerEntry->amount - $ledgerEntry->paid_amount) : 0;
                if (!is_numeric($cleanPayLedger) || floatval($cleanPayLedger) <= 0 || floatval($cleanPayLedger) > $remaining) {
                    $retry = "❌ Payment must be a number between $0.01 and the remaining balance ($" . number_format($remaining, 2) . ").";
                }
            } elseif ($flow['name'] === 'editstaff' && $stepName === 'value') {
                $fieldCheck = $this->validateStaffFieldValue($flow['data']['field'] ?? '', $text, $flow['data']['user_id'] ?? 0);
                if ($fieldCheck !== true) {
                    $retry = $fieldCheck;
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
            if (empty($data['staff_id'])) {
                GeneralSettings::sendTelegramNotification("⚠️ A staff member is required. Use <code>/addtask &lt;staff&gt; &lt;task title&gt;</code>.", null, $chatId);
                return;
            }
            $dueRaw = trim($data['due'] ?? '');
            $task = StaffTask::create([
                'staff_user_id' => $data['staff_id'],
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

        if ($name === 'addstaff') {
            $created = $this->createStaffAccount($data);
            if (!$created['success']) {
                GeneralSettings::sendTelegramNotification("⚠️ " . $created['message'], null, $chatId);
                return;
            }
            $newUser = $created['user'];
            $detail = $newUser->staffDetail;
            $confirmMsg = "✅ <b>Staff account created!</b>\n"
                        . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                        . "👤 <b>Name:</b> " . htmlspecialchars($newUser->name) . "\n"
                        . "📧 <b>Email:</b> " . htmlspecialchars($newUser->email) . "\n"
                        . "🆔 <b>User ID:</b> #{$newUser->id}\n"
                        . "🎫 <b>Staff ID:</b> " . htmlspecialchars($detail->staff_id ?? '—') . "\n"
                        . "💼 <b>Position:</b> " . htmlspecialchars($detail->position ?? '—') . "\n"
                        . "💰 <b>Rate:</b> $" . number_format(floatval($detail->hourly_rate ?? 0), 2) . "/hr (" . htmlspecialchars($detail->pay_schedule ?? 'bi-weekly') . ")\n";
            if (!empty($created['pin'])) {
                $confirmMsg .= "🔒 <b>Security PIN:</b> <code>{$created['pin']}</code> (share this with them privately)\n";
            }
            $confirmMsg .= !empty($created['emailed'])
                ? "📧 <i>Temporary login credentials emailed to the staff member.</i>"
                : "🔑 <i>Use the password you set — share it with them privately.</i>";
            GeneralSettings::sendTelegramNotification($confirmMsg, null, $chatId);
            $this->sendStaffCard($newUser, $chatId);
            return;
        }

        if ($name === 'addclient') {
            $created = $this->createClientAccount($data);
            if (!$created['success']) {
                GeneralSettings::sendTelegramNotification("⚠️ " . $created['message'], null, $chatId);
                return;
            }
            $newClient = $created['user'];
            $confirmMsg = "✅ <b>Client account created!</b>\n"
                        . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                        . "👤 <b>Name:</b> " . htmlspecialchars($newClient->name) . "\n"
                        . "📧 <b>Email:</b> " . htmlspecialchars($newClient->email) . "\n"
                        . "🆔 <b>User ID:</b> #{$newClient->id} (#CLI-" . sprintf('%05d', $newClient->id) . ")\n";
            if (!empty($created['pin'])) {
                $confirmMsg .= "🔒 <b>Security PIN:</b> <code>{$created['pin']}</code>\n";
            }
            $confirmMsg .= !empty($created['emailed'])
                ? "📧 <i>Temporary login credentials emailed to the client.</i>"
                : "🔑 <i>Use the password you set — share it with them privately.</i>";
            GeneralSettings::sendTelegramNotification($confirmMsg, null, $chatId);
            return;
        }

        if ($name === 'adjustbalance') {
            $adjUser = User::with('staffDetail')->find($data['staff_user_id'] ?? 0);
            if (!$adjUser) {
                GeneralSettings::sendTelegramNotification("❌ Staff member not found anymore.", null, $chatId);
                return;
            }
            $adjType = strtolower(trim($data['type'] ?? 'bonus'));
            $adjAmount = floatval(str_replace(['$', ','], '', (string)($data['amount'] ?? 0)));
            $paidRaw = trim((string)($data['paid'] ?? 'skip'));
            $paidAmount = (strtolower($paidRaw) === 'skip' || $paidRaw === '') ? 0.0 : floatval(str_replace(['$', ','], '', $paidRaw));
            $adjStatus = 'approved';
            if ($paidAmount >= $adjAmount && $adjAmount > 0) {
                $adjStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $adjStatus = 'partially_paid';
            }
            $adjDesc = (strtolower(trim($data['description'] ?? '')) === 'skip') ? ucfirst($adjType) . ' adjustment via Telegram' : ($data['description'] ?? '');
            $entry = StaffLedgerEntry::create([
                'user_id' => $adjUser->id,
                'type' => $adjType,
                'amount' => $adjAmount,
                'paid_amount' => $paidAmount,
                'status' => $adjStatus,
                'description' => $adjDesc,
                'entry_date' => now()->toDateString(),
                'created_by' => 'admin',
            ]);
            $this->recalcStaffLedger($adjUser);
            try { ActivityLog::log('Ledger Adjustment (Telegram)', ucfirst($adjType) . ' $' . number_format($adjAmount, 2) . ' for ' . $adjUser->name); } catch (\Throwable $e) {}
            $adjUser->refresh();
            $detail = $adjUser->staffDetail;
            GeneralSettings::sendTelegramNotification(
                "✅ <b>Ledger entry #{$entry->id} added</b> for <b>" . htmlspecialchars($adjUser->name) . "</b>\n"
                . "💵 " . ucfirst($adjType) . ": <b>$" . number_format($adjAmount, 2) . "</b> [" . ucfirst($adjStatus) . "]\n"
                . "📝 <i>" . htmlspecialchars($adjDesc) . "</i>\n"
                . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                . "💰 Bonus outstanding: $" . number_format(floatval($detail->bonus ?? 0), 2) . "\n"
                . "💳 Reimbursement outstanding: $" . number_format(floatval($detail->reimbursement ?? 0), 2) . "\n"
                . "⚠️ Debt outstanding: $" . number_format(floatval($detail->debt ?? 0), 2),
                null, $chatId
            );
            return;
        }

        if ($name === 'paystaff') {
            $payUser = $this->resolveStaffRef($data['staff_user_id'] ?? '');
            if (!$payUser) {
                $payUser = User::find($data['staff_user_id'] ?? 0);
            }
            if (!$payUser) {
                GeneralSettings::sendTelegramNotification("❌ Staff member not found anymore.", null, $chatId);
                return;
            }
            $payAmount = floatval(str_replace(['$', ','], '', (string)($data['amount'] ?? 0)));
            $payNotes = (strtolower(trim($data['notes'] ?? '')) === 'skip') ? '' : trim((string)($data['notes'] ?? ''));
            $payResult = $this->payStaffNow($payUser, $payAmount, $payNotes);
            GeneralSettings::sendTelegramNotification(($payResult['success'] ? '✅ ' : '⚠️ ') . $payResult['message'] . ($payResult['success'] ? "\n👤 Paid to <b>" . htmlspecialchars($payUser->name) . "</b>." : ''), null, $chatId);
            return;
        }

        if ($name === 'payledger') {
            $entry = StaffLedgerEntry::find($data['entry_id'] ?? 0);
            if (!$entry) {
                GeneralSettings::sendTelegramNotification("❌ Ledger entry not found anymore.", null, $chatId);
                return;
            }
            $payAmt = floatval(str_replace(['$', ','], '', (string)($data['amount'] ?? 0)));
            GeneralSettings::sendTelegramNotification($this->applyLedgerPayment($entry, $payAmt), null, $chatId);
            return;
        }

        if ($name === 'editstaff') {
            $editUser = User::with('staffDetail')->find($data['user_id'] ?? 0);
            if (!$editUser) {
                GeneralSettings::sendTelegramNotification("❌ Staff member not found anymore.", null, $chatId);
                return;
            }
            $res = $this->applyStaffField($editUser, $data['field'] ?? '', $data['value'] ?? '');
            GeneralSettings::sendTelegramNotification($res['message'], null, $chatId);
            if ($res['success']) {
                $this->sendStaffCard($editUser, $chatId);
            }
            return;
        }

        if ($name === 'confirmdelete') {
            $confirmText = strtoupper(trim($data['confirm'] ?? ''));
            if ($confirmText !== 'DELETE') {
                GeneralSettings::sendTelegramNotification("🛑 <b>Deletion cancelled</b> — you didn't type DELETE. Account kept safe.", null, $chatId);
                return;
            }
            $delUser = User::find($data['user_id'] ?? 0);
            if (!$delUser) {
                GeneralSettings::sendTelegramNotification("❌ Account not found anymore.", null, $chatId);
                return;
            }
            $delLabel = $data['label'] ?? $delUser->name;
            $delKind = $data['kind'] ?? 'user';
            if ($delKind === 'staff' && !$delUser->hasRole('staff')) {
                GeneralSettings::sendTelegramNotification("⚠️ <b>" . htmlspecialchars($delLabel) . "</b> is not a staff member — deletion blocked.", null, $chatId);
                return;
            }
            if ($delKind === 'user' && $delUser->hasRole('admin')) {
                GeneralSettings::sendTelegramNotification("🛡️ <b>Admin accounts cannot be deleted via Telegram.</b>", null, $chatId);
                return;
            }
            try {
                $delUser->delete();
                try { ActivityLog::log('User Deleted (Telegram)', "Deleted {$delKind} {$delLabel} (#{$delUser->id})"); } catch (\Throwable $e) {}
                GeneralSettings::sendTelegramNotification("🗑 <b>Account deleted:</b> " . htmlspecialchars($delLabel) . " (#{$delUser->id}).", null, $chatId);
            } catch (\Throwable $e) {
                GeneralSettings::sendTelegramNotification("⚠️ Could not delete <b>" . htmlspecialchars($delLabel) . "</b>: " . htmlspecialchars($e->getMessage()), null, $chatId);
            }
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

            $this->sendEmailNotification($client->email, $subject, $bodyText);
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

    // ============ Staff management helpers (mirror admin portal mechanics) ============

    private function resolveStaffRef($ref)
    {
        $ref = trim((string)$ref);
        if ($ref === '') {
            return null;
        }
        if (str_starts_with(strtoupper($ref), 'STF-')) {
            $detail = StaffDetail::where('staff_id', strtoupper($ref))->first();
            return $detail ? User::with('staffDetail')->find($detail->user_id) : null;
        }
        $user = $this->resolveUserRef($ref);
        if (!$user) {
            return null;
        }
        $user->load('staffDetail');
        return $user->staffDetail ? $user : null;
    }

    private function computeStaffBalance($user)
    {
        $detail = $user->staffDetail;
        $hourlyRate = $detail ? floatval($detail->hourly_rate ?? 0) : 0;
        $timeLogs = StaffTimeLog::where('user_id', $user->id)->whereNotNull('clocked_out_at')->get();
        $totalSeconds = (int)$timeLogs->sum(function ($log) {
            $dur = (int)($log->duration_seconds ?? 0);
            if ($dur !== 0) {
                return $dur;
            }
            return ($log->clocked_in_at && $log->clocked_out_at) ? (int)$log->clocked_in_at->diffInSeconds($log->clocked_out_at) : 0;
        });
        $totalHours = round($totalSeconds / 3600, 2);
        $totalEarned = round($totalHours * $hourlyRate, 2);

        $entries = StaffLedgerEntry::where('user_id', $user->id)->get();
        $reimbursements = $entries->where('type', 'reimbursement')->where('status', 'approved')->sum('amount');
        $bonuses = $entries->where('type', 'bonus')->where('status', 'approved')->sum('amount');
        $debts = $entries->where('type', 'debt')->where('status', 'approved')->sum('amount');
        $netLedger = ($reimbursements + $bonuses) - $debts;

        $totalGross = $totalEarned + $netLedger;
        $totalPaidOut = StaffPayoutRequest::where('user_id', $user->id)->whereIn('status', ['approved', 'paid'])->sum('amount');
        $pendingPayouts = StaffPayoutRequest::where('user_id', $user->id)->where('status', 'pending')->sum('amount');

        return [
            'rate' => $hourlyRate,
            'hours' => $totalHours,
            'earned' => $totalEarned,
            'net_adj' => round($netLedger, 2),
            'gross' => round($totalGross, 2),
            'paid_out' => round(floatval($totalPaidOut), 2),
            'pending' => round(floatval($pendingPayouts), 2),
            'claimable' => round(max(0, $totalGross - $totalPaidOut - $pendingPayouts), 2),
        ];
    }

    private function sendStaffBalanceMsg($user, $chatId)
    {
        $b = $this->computeStaffBalance($user);
        $msg = "💰 <b>Staff Balance — " . htmlspecialchars($user->name) . "</b>\n"
             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
             . "⏱️ <b>Hourly Rate:</b> $" . number_format($b['rate'], 2) . "/hr\n"
             . "🕒 <b>Hours Worked:</b> {$b['hours']} hrs\n"
             . "💵 <b>Accumulated Wages:</b> $" . number_format($b['earned'], 2) . "\n"
             . "📊 <b>Net Adjustments:</b> " . ($b['net_adj'] >= 0 ? '+' : '-') . "$" . number_format(abs($b['net_adj']), 2) . "\n"
             . "💳 <b>Disbursed / Paid:</b> $" . number_format($b['paid_out'], 2) . "\n"
             . "⏳ <b>Pending Payout Holds:</b> $" . number_format($b['pending'], 2) . "\n"
             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
             . "💎 <b>Available Claimable Balance:</b> $" . number_format($b['claimable'], 2);
        GeneralSettings::sendTelegramNotification($msg, null, $chatId);
    }

    private function sendStaffCard($user, $chatId)
    {
        $detail = $user->staffDetail;
        $isLocked = (bool)($user->is_locked ?? false) || (!empty($user->account_locked_until) && $user->account_locked_until > now());
        $isActive = $detail ? (bool)$detail->is_active : true;
        $openShift = StaffTimeLog::where('user_id', $user->id)->whereNull('clocked_out_at')->first();
        $pendingTasks = StaffTask::where('staff_user_id', $user->id)->whereIn('status', ['review', 'pending'])->count();
        $b = $this->computeStaffBalance($user);

        $msg = "👩‍💼 <b>Staff Card — " . htmlspecialchars($user->name) . "</b>\n"
             . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
             . "🆔 <b>User ID:</b> #{$user->id}\n"
             . "🎫 <b>Staff ID:</b> " . htmlspecialchars($detail->staff_id ?? '—') . "\n"
             . "📧 <b>Email:</b> " . htmlspecialchars($user->email) . "\n"
             . "📞 <b>Phone:</b> " . htmlspecialchars($user->phone ?: '—') . "\n"
             . "💼 <b>Position:</b> " . htmlspecialchars($detail->position ?? '—') . "\n"
             . "💰 <b>Rate:</b> $" . number_format(floatval($detail->hourly_rate ?? 0), 2) . "/hr (" . htmlspecialchars($detail->pay_schedule ?? '—') . ")\n"
             . "📅 <b>Next Pay:</b> " . (!empty($detail->next_pay_date) ? \Illuminate\Support\Carbon::parse($detail->next_pay_date)->format('M d, Y') : '—') . "\n"
             . "📌 <b>Account:</b> " . ($isLocked ? '🔒 Suspended/Locked' : '🟢 Active login') . " • Record: " . ($isActive ? '🟢 Active' : '⚫ Closed/Inactive') . "\n"
             . "⏱️ <b>Shift:</b> " . ($openShift ? '🟢 Clocked in since ' . $openShift->clocked_in_at->format('H:i') : 'Not clocked in') . "\n"
             . "📋 <b>Pending Tasks:</b> {$pendingTasks}\n"
             . "💎 <b>Claimable Balance:</b> $" . number_format($b['claimable'], 2) . "\n\n"
             . "👇 <b>Manage — tap an action:</b>";

        $lockLabel = $isLocked ? '🟢 Activate Account' : '🔒 Suspend Account';
        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => $lockLabel, 'callback_data' => "stafflock:{$user->id}"],
                    ['text' => '💰 Balance', 'callback_data' => "staffbal:{$user->id}"],
                ],
                [
                    ['text' => '💳 Payouts', 'callback_data' => "staffpays:{$user->id}"],
                    ['text' => '📋 Tasks', 'callback_data' => "stafftasks:{$user->id}"],
                ],
                [
                    ['text' => '✏️ Edit info…', 'callback_data' => "staffeditmenu:{$user->id}"],
                    ['text' => '🗑 Delete Staff…', 'callback_data' => "staffdel:{$user->id}"],
                ],
            ]
        ];
        GeneralSettings::sendTelegramNotification($msg, $keyboard, $chatId);
    }

    private function toggleStaffLock($user, $mode = 'toggle')
    {
        $currentlyLocked = (bool)($user->is_locked ?? false) || (!empty($user->account_locked_until) && $user->account_locked_until > now());
        $detail = $user->staffDetail;
        $action = 'toggle';

        if ($mode === 'unlock') {
            $action = 'unlock';
        } elseif ($mode === 'close') {
            $action = 'close';
        } elseif ($mode === 'lock') {
            $action = 'lock';
        } elseif ($currentlyLocked) {
            $action = 'unlock';
        } else {
            $action = 'lock';
        }

        if ($action === 'lock' || $action === 'close') {
            $user->is_locked = true;
            $user->account_locked_until = now()->addDays(365);
            $user->save();
            if ($action === 'close' && $detail) {
                $detail->update(['is_active' => 0]);
            }
            try { \App\Models\SystemAuditLog::logAction($action === 'close' ? 'STAFF_CLOSED' : 'STAFF_LOCKED', "Admin " . ($action === 'close' ? 'closed' : 'locked') . " staff member #{$user->id} ({$user->email}) via Telegram", null, 'admin'); } catch (\Throwable $e) {}
            try { ActivityLog::log($action === 'close' ? 'Staff Closed (Telegram)' : 'Staff Suspended (Telegram)', $user->name . ' account ' . ($action === 'close' ? 'closed' : 'suspended')); } catch (\Throwable $e) {}
            return ($action === 'close' ? "⚫ " : "🔒 ") . "<b>" . htmlspecialchars($user->name) . "</b> has been " . ($action === 'close' ? "<b>closed</b> — login locked and staff record marked inactive." : "<b>suspended</b> — login is now locked.") . "\nReopen anytime with <code>/reopenstaff</code>.";
        }

        $user->is_locked = false;
        $user->account_locked_until = null;
        $user->failed_pin_attempts = 0;
        $user->save();
        if ($detail && !$detail->is_active) {
            $detail->update(['is_active' => 1]);
        }
        try { \App\Models\SystemAuditLog::logAction('STAFF_UNLOCKED', "Admin unlocked staff member #{$user->id} ({$user->email}) via Telegram", null, 'admin'); } catch (\Throwable $e) {}
        try { ActivityLog::log('Staff Unsuspended (Telegram)', $user->name . ' account reactivated'); } catch (\Throwable $e) {}
        return "🟢 <b>" . htmlspecialchars($user->name) . "</b> is <b>active again</b> — locks cleared, PIN attempts reset.";
    }

    private function staffFieldAliases()
    {
        return [
            'position' => ['target' => 'detail', 'column' => 'position', 'label' => 'Position'],
            'rate' => ['target' => 'detail', 'column' => 'hourly_rate', 'label' => 'Hourly Rate'],
            'hourly_rate' => ['target' => 'detail', 'column' => 'hourly_rate', 'label' => 'Hourly Rate'],
            'staffid' => ['target' => 'detail', 'column' => 'staff_id', 'label' => 'Staff ID'],
            'staff_id' => ['target' => 'detail', 'column' => 'staff_id', 'label' => 'Staff ID'],
            'payschedule' => ['target' => 'detail', 'column' => 'pay_schedule', 'label' => 'Pay Schedule'],
            'pay_schedule' => ['target' => 'detail', 'column' => 'pay_schedule', 'label' => 'Pay Schedule'],
            'nextpaydate' => ['target' => 'detail', 'column' => 'next_pay_date', 'label' => 'Next Pay Date'],
            'positon' => ['target' => 'detail', 'column' => 'position', 'label' => 'Position'],
            'name' => ['target' => 'user', 'column' => 'name', 'label' => 'Name'],
            'phone' => ['target' => 'user', 'column' => 'phone', 'label' => 'Phone'],
            'email' => ['target' => 'user', 'column' => 'email', 'label' => 'Email'],
            'address' => ['target' => 'user', 'column' => 'address', 'label' => 'Address'],
            'hours' => ['target' => 'computed', 'column' => 'hours', 'label' => 'Hours Worked'],
            'hoursworked' => ['target' => 'computed', 'column' => 'hours', 'label' => 'Hours Worked'],
            'wages' => ['target' => 'computed', 'column' => 'wages', 'label' => 'Accumulated Wages'],
            'earned' => ['target' => 'computed', 'column' => 'wages', 'label' => 'Accumulated Wages'],
            'paid' => ['target' => 'computed', 'column' => 'paid', 'label' => 'Disbursed / Paid'],
            'disbursed' => ['target' => 'computed', 'column' => 'paid', 'label' => 'Disbursed / Paid'],
            'paidout' => ['target' => 'computed', 'column' => 'paid', 'label' => 'Disbursed / Paid'],
            'pending' => ['target' => 'computed', 'column' => 'pending', 'label' => 'Pending Payout Holds'],
            'pendingholds' => ['target' => 'computed', 'column' => 'pending', 'label' => 'Pending Payout Holds'],
            'adjustments' => ['target' => 'computed', 'column' => 'adjustments', 'label' => 'Net Adjustments'],
            'netadjustments' => ['target' => 'computed', 'column' => 'adjustments', 'label' => 'Net Adjustments'],
            'balance' => ['target' => 'computed', 'column' => 'balance', 'label' => 'Claimable Balance'],
            'claimable' => ['target' => 'computed', 'column' => 'balance', 'label' => 'Claimable Balance'],
        ];
    }

    private function validateStaffFieldValue($field, $value, $userId)
    {
        $aliases = $this->staffFieldAliases();
        $key = strtolower(trim((string)$field));
        if (!isset($aliases[$key])) {
            return "❌ Unknown field '{$field}'.\nUse: position, rate, staffid, payschedule, nextpaydate, name, phone, email, address, hours, wages, paid, pending, adjustments or balance.";
        }
        $value = trim((string)$value);
        if ($value === '') {
            return "❌ Empty value — reply with the new value, or /cancel.";
        }
        $column = $aliases[$key]['column'];
        if ($column === 'hourly_rate') {
            $clean = str_replace(['$', ','], '', $value);
            if (!is_numeric($clean) || floatval($clean) < 0) {
                return "❌ Rate must be a number like <code>40</code> or <code>42.50</code>.";
            }
        } elseif ($column === 'staff_id') {
            $sid = strtoupper($value);
            if (!preg_match('/^[A-Z0-9\-]{3,20}$/', $sid)) {
                return "❌ Staff ID must be 3–20 characters (letters, numbers, dashes), e.g. <code>STF-JANE01</code>.";
            }
            $exists = StaffDetail::where('staff_id', $sid)->where('user_id', '!=', $userId)->exists();
            if ($exists) {
                return "❌ Staff ID '{$sid}' is already taken by another staff member.";
            }
        } elseif ($column === 'pay_schedule') {
            if (!in_array(strtolower($value), ['weekly', 'bi-weekly', 'monthly', 'semi-monthly', 'quarterly'], true)) {
                return "❌ Invalid pay schedule. Use: weekly, bi-weekly, semi-monthly, monthly or quarterly.";
            }
        } elseif ($column === 'next_pay_date') {
            if (!strtotime($value)) {
                return "❌ Couldn't read that date. Reply like <code>2026-12-20</code>.";
            }
        } elseif ($column === 'email') {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return "❌ '{$value}' doesn't look like a valid email.";
            }
            if (User::where('email', $value)->where('id', '!=', $userId)->exists()) {
                return "❌ That email already belongs to another account.";
            }
        }
        if (in_array($column, ['hours', 'wages', 'paid', 'pending', 'adjustments', 'balance'], true)) {
            $clean = str_replace(['$', ','], '', $value);
            if (!is_numeric($clean)) {
                return "❌ " . $aliases[$key]['label'] . " must be a number, e.g. <code>40</code>, <code>40.5</code> or <code>1500</code>.";
            }
            $num = floatval($clean);
            if ($column !== 'adjustments' && $num < 0) {
                return "❌ " . $aliases[$key]['label'] . " cannot be negative" . ($column === 'adjustments' ? '' : '') . ".";
            }
            if ($column === 'hours' && $num > 10000) {
                return "❌ Hours look too large (max 10,000).";
            }
        }
        return true;
    }

    private function applyStaffField($user, $field, $value)
    {
        $aliases = $this->staffFieldAliases();
        $key = strtolower(trim((string)$field));
        $value = trim((string)$value);

        $validation = $this->validateStaffFieldValue($key, $value, $user->id);
        if ($validation !== true) {
            return ['success' => false, 'message' => $validation];
        }

        $spec = $aliases[$key];
        $column = $spec['column'];
        $storedValue = $value;

        if ($spec['target'] === 'computed') {
            return $this->applyStaffComputedField($user, $column, $value);
        }

        if ($spec['target'] === 'detail') {
            $detail = $user->staffDetail;
            if (!$detail) {
                $detail = StaffDetail::create([
                    'user_id' => $user->id,
                    'staff_id' => 'STF-' . rand(100000, 999999),
                    'is_active' => 1,
                ]);
                $user->setRelation('staffDetail', $detail);
            }
            if ($column === 'hourly_rate') {
                $storedValue = floatval(str_replace(['$', ','], '', $value));
            } elseif ($column === 'staff_id') {
                $storedValue = strtoupper($value);
            } elseif ($column === 'pay_schedule') {
                $storedValue = strtolower($value);
            } elseif ($column === 'next_pay_date') {
                $storedValue = date('Y-m-d', strtotime($value));
            }
            $detail->{$column} = $storedValue;
            $detail->save();
        } else {
            $user->{$column} = $value;
            $user->save();
        }

        try { ActivityLog::log('Staff Updated (Telegram)', "Updated {$spec['label']} for {$user->name} (#{$user->id}) to: {$storedValue}"); } catch (\Throwable $e) {}

        $displayValue = ($column === 'hourly_rate') ? '$' . number_format(floatval($storedValue), 2) . '/hr' : (string)$storedValue;
        return [
            'success' => true,
            'message' => "✅ <b>" . htmlspecialchars($user->name) . "'s " . $spec['label'] . " updated</b> to <code>" . htmlspecialchars($displayValue) . "</code>.",
        ];
    }

    /**
     * Set a computed wage figure (hours / wages / paid / pending / adjustments / claimable)
     * to an exact target by booking the correcting entry (time log, payout request or ledger offset).
     */
    private function applyStaffComputedField($user, $column, $value)
    {
        $user->loadMissing('staffDetail');
        $b = $this->computeStaffBalance($user);
        $target = floatval(str_replace(['$', ','], '', trim((string)$value)));
        $labels = [
            'hours' => 'Hours Worked',
            'wages' => 'Accumulated Wages',
            'paid' => 'Disbursed / Paid',
            'pending' => 'Pending Payout Holds',
            'adjustments' => 'Net Adjustments',
            'balance' => 'Claimable Balance',
        ];
        $label = $labels[$column] ?? $column;
        $fmtMoney = function ($n) {
            return '$' . number_format(floatval($n), 2);
        };

        $correctHours = function ($deltaSeconds) use ($user, $b) {
            $deltaSeconds = (int)round($deltaSeconds);
            if ($deltaSeconds === 0) {
                return;
            }
            $data = [
                'user_id' => $user->id,
                'duration_seconds' => $deltaSeconds,
                'hourly_rate_at_time' => $b['rate'],
                'earned_amount' => round($deltaSeconds / 3600 * $b['rate'], 2),
            ];
            if ($deltaSeconds > 0) {
                $data['clocked_in_at'] = now()->subSeconds($deltaSeconds);
                $data['clocked_out_at'] = now();
            } else {
                $data['clocked_in_at'] = now();
                $data['clocked_out_at'] = now();
            }
            StaffTimeLog::create($data);
        };

        $offsetLedger = function ($delta, $purpose) use ($user) {
            if (abs($delta) < 0.005) {
                return;
            }
            StaffLedgerEntry::create([
                'user_id' => $user->id,
                'type' => $delta > 0 ? 'bonus' : 'debt',
                'amount' => round(abs($delta), 2),
                'paid_amount' => 0,
                'status' => 'approved',
                'description' => $purpose,
                'entry_date' => now()->toDateString(),
                'created_by' => 'admin',
            ]);
            $this->recalcStaffLedger($user);
        };

        $detailNote = '';
        switch ($column) {
            case 'hours':
                $currentSeconds = (int)StaffTimeLog::where('user_id', $user->id)->whereNotNull('clocked_out_at')->get()->sum(function ($log) {
                    $dur = (int)($log->duration_seconds ?? 0);
                    return $dur !== 0 ? $dur : (($log->clocked_in_at && $log->clocked_out_at) ? (int)$log->clocked_in_at->diffInSeconds($log->clocked_out_at) : 0);
                });
                $correctHours($target * 3600 - $currentSeconds);
                break;

            case 'wages':
                if ($b['rate'] <= 0) {
                    return ['success' => false, 'message' => "❌ Cannot set Accumulated Wages while the hourly rate is \$0.00 — set the rate first: <code>/editstaff " . $user->id . " rate 40</code>, then retry."];
                }
                $correctHours(($target - $b['earned']) / $b['rate'] * 3600);
                break;

            case 'paid':
                $delta = $target - $b['paid_out'];
                if ($delta < -0.005) {
                    return ['success' => false, 'message' => "❌ Disbursed / Paid is already <b>" . $fmtMoney($b['paid_out']) . "</b> — recorded payouts can't be reduced. Use a <b>debt</b> adjustment via <code>/adjustbalance</code> to offset instead."];
                }
                if ($delta > 0.005) {
                    StaffPayoutRequest::create([
                        'user_id' => $user->id,
                        'amount' => round($delta, 2),
                        'status' => 'paid',
                        'notes' => 'Telegram correction: Disbursed/Paid set to ' . $fmtMoney($target),
                    ]);
                    $detailNote = "\nRecorded as a paid payout of <b>" . $fmtMoney($delta) . "</b>.";
                }
                break;

            case 'pending':
                $delta = $target - $b['pending'];
                if ($delta > 0.005) {
                    StaffPayoutRequest::create([
                        'user_id' => $user->id,
                        'amount' => round($delta, 2),
                        'status' => 'pending',
                        'notes' => 'Telegram correction: Pending Holds set to ' . $fmtMoney($target),
                    ]);
                    $detailNote = "\nNew pending hold of <b>" . $fmtMoney($delta) . "</b> created — approve or reject it from Payouts.";
                } elseif ($delta < -0.005) {
                    $remaining = abs($delta);
                    $pendings = StaffPayoutRequest::where('user_id', $user->id)->where('status', 'pending')->orderBy('id', 'asc')->get();
                    foreach ($pendings as $p) {
                        if ($remaining <= 0.005) {
                            break;
                        }
                        $amt = floatval($p->amount);
                        if ($amt <= $remaining + 0.005) {
                            $p->update(['status' => 'rejected', 'notes' => trim(($p->notes ?? '') . ' [Cancelled by Telegram pending-hold correction]')]);
                            $remaining -= $amt;
                        } else {
                            $p->update(['amount' => round($amt - $remaining, 2), 'notes' => trim(($p->notes ?? '') . ' [Reduced by Telegram pending-hold correction]')]);
                            $remaining = 0;
                        }
                    }
                    $detailNote = "\nPending holds reduced by <b>" . $fmtMoney(abs($delta)) . "</b> (oldest requests rejected/reduced).";
                }
                break;

            case 'adjustments':
                $offsetLedger($target - $b['net_adj'], 'Telegram correction: Net Adjustments set to ' . $fmtMoney($target));
                break;

            case 'balance':
                $rawClaimable = $b['gross'] - $b['paid_out'] - $b['pending'];
                $offsetLedger($target - $rawClaimable, 'Telegram correction: Claimable Balance set to ' . $fmtMoney($target));
                break;

            default:
                return ['success' => false, 'message' => "❌ Unsupported wages field '{$column}'."];
        }

        try { ActivityLog::log('Staff Wages Updated (Telegram)', "{$label} for {$user->name} (#{$user->id}) set to {$target}"); } catch (\Throwable $e) {}

        $fresh = $this->computeStaffBalance($user);
        $actualMap = [
            'hours' => $fresh['hours'] . ' hrs',
            'wages' => $fmtMoney($fresh['earned']),
            'paid' => $fmtMoney($fresh['paid_out']),
            'pending' => $fmtMoney($fresh['pending']),
            'adjustments' => ($fresh['net_adj'] >= 0 ? '+' : '-') . $fmtMoney(abs($fresh['net_adj'])),
            'balance' => $fmtMoney($fresh['claimable']),
        ];
        $actual = $actualMap[$column] ?? (string)$target;

        return [
            'success' => true,
            'message' => "✅ <b>" . htmlspecialchars($user->name) . "'s {$label} set</b> to <code>" . htmlspecialchars($actual) . "</code>." . $detailNote . "\n💎 Claimable balance now: <b>" . $fmtMoney($fresh['claimable']) . "</b>",
        ];
    }

    private function staffFieldDisplayValue($user, $field)
    {
        $aliases = $this->staffFieldAliases();
        $key = strtolower(trim((string)$field));
        if (!isset($aliases[$key])) {
            return '—';
        }
        $spec = $aliases[$key];
        $user->loadMissing('staffDetail');
        if ($spec['target'] === 'computed') {
            $b = $this->computeStaffBalance($user);
            switch ($spec['column']) {
                case 'hours':
                    return $b['hours'] . ' hrs';
                case 'wages':
                    return '$' . number_format($b['earned'], 2);
                case 'paid':
                    return '$' . number_format($b['paid_out'], 2);
                case 'pending':
                    return '$' . number_format($b['pending'], 2);
                case 'adjustments':
                    return ($b['net_adj'] >= 0 ? '+' : '-') . '$' . number_format(abs($b['net_adj']), 2);
                case 'balance':
                    return '$' . number_format($b['claimable'], 2);
            }
            return '—';
        }
        if ($spec['target'] === 'detail') {
            $v = $user->staffDetail ? $user->staffDetail->{$spec['column']} : null;
            if ($spec['column'] === 'hourly_rate') {
                return '$' . number_format(floatval($v ?? 0), 2) . '/hr';
            }
            return ($v === null || $v === '') ? '—' : (string)$v;
        }
        $v = $user->{$spec['column']} ?? null;
        return ($v === null || $v === '') ? '—' : (string)$v;
    }

    private function recalcStaffLedger($user)
    {
        try {
            $detail = $user->staffDetail;
            if ($detail) {
                $totals = $user->staffLedgerEntries()
                    ->where('status', '!=', 'pending')
                    ->selectRaw("
                        SUM(CASE WHEN type = 'reimbursement' THEN (amount - paid_amount) ELSE 0 END) as total_reim,
                        SUM(CASE WHEN type = 'debt' THEN (amount - paid_amount) ELSE 0 END) as total_debt,
                        SUM(CASE WHEN type = 'bonus' THEN (amount - paid_amount) ELSE 0 END) as total_bonus
                    ")
                    ->first();
                $detail->update([
                    'reimbursement' => max(0, $totals->total_reim ?: 0.00),
                    'debt' => max(0, $totals->total_debt ?: 0.00),
                    'bonus' => max(0, $totals->total_bonus ?: 0.00),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram recalcStaffLedger failed: ' . $e->getMessage());
        }
    }

    private function payStaffNow($user, $amount, $notes = '')
    {
        $payout = StaffPayoutRequest::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'status' => 'pending',
            'notes' => $notes !== '' ? $notes : 'Paid via Telegram by Admin',
        ]);
        $res = TelegramApprovalService::approveStaffPayout($payout->id, 'Telegram Admin');
        $res['payout'] = $payout;
        return $res;
    }

    private function applyLedgerPayment($entry, $amount)
    {
        $remaining = floatval($entry->amount - $entry->paid_amount);
        if ($amount <= 0 || $amount > $remaining) {
            return "⚠️ Payment must be between $0.01 and the remaining balance ($" . number_format($remaining, 2) . ") on entry #{$entry->id}.";
        }
        $newPaid = floatval($entry->paid_amount) + $amount;
        $status = 'partially_paid';
        if ($newPaid >= floatval($entry->amount)) {
            $status = 'paid';
        }
        $entry->update([
            'paid_amount' => $newPaid,
            'status' => $status,
        ]);
        $entryUser = $entry->user;
        if ($entryUser) {
            $entryUser->load('staffDetail');
            $this->recalcStaffLedger($entryUser);
        }
        try { ActivityLog::log('Ledger Payment (Telegram)', 'Recorded $' . number_format($amount, 2) . ' payment on ledger entry #' . $entry->id); } catch (\Throwable $e) {}
        $newRemaining = floatval($entry->amount) - $newPaid;
        return "✅ <b>Payment recorded on ledger entry #{$entry->id}.</b>\n"
             . "💵 Paid: <b>$" . number_format($newPaid, 2) . "</b> of $" . number_format(floatval($entry->amount), 2)
             . " — remaining <b>$" . number_format($newRemaining, 2) . "</b> [" . ucfirst($status) . "]\n"
             . "👤 " . htmlspecialchars($entryUser ? $entryUser->name : 'Staff');
    }

    private function calcNextPayDateSimple($schedule)
    {
        $base = now();
        switch (strtolower((string)$schedule)) {
            case 'weekly':
                return $base->addDays(7)->toDateString();
            case 'semi-monthly':
                return $base->addDays(15)->toDateString();
            case 'monthly':
                return $base->addMonthNoOverflow()->toDateString();
            case 'quarterly':
                return $base->addMonthsNoOverflow(3)->toDateString();
            case 'bi-weekly':
            default:
                return $base->addDays(14)->toDateString();
        }
    }

    private function createStaffAccount($data)
    {
        try {
            $email = trim((string)($data['email'] ?? ''));
            if (User::where('email', $email)->exists()) {
                return ['success' => false, 'message' => "An account with email '{$email}' already exists."];
            }

            $staffIdRaw = strtoupper(trim((string)($data['staffid'] ?? '')));
            if ($staffIdRaw === '' || strtolower($staffIdRaw) === 'SKIP') {
                do {
                    $staffId = 'STF-' . rand(100000, 999999);
                } while (StaffDetail::where('staff_id', $staffId)->exists());
            } else {
                if (StaffDetail::where('staff_id', $staffIdRaw)->exists()) {
                    return ['success' => false, 'message' => "Staff ID '{$staffIdRaw}' is already taken."];
                }
                $staffId = $staffIdRaw;
            }

            $positionRaw = trim((string)($data['position'] ?? ''));
            $position = (strtolower($positionRaw) === 'skip' || $positionRaw === '') ? 'Staff' : $positionRaw;
            $rateRaw = trim((string)($data['rate'] ?? 'skip'));
            $hourlyRate = (strtolower($rateRaw) === 'skip' || $rateRaw === '') ? 0 : floatval(str_replace(['$', ','], '', $rateRaw));
            $scheduleRaw = strtolower(trim((string)($data['payschedule'] ?? 'skip')));
            $paySchedule = in_array($scheduleRaw, ['weekly', 'bi-weekly', 'monthly', 'semi-monthly', 'quarterly'], true) ? $scheduleRaw : 'bi-weekly';
            $phoneRaw = trim((string)($data['phone'] ?? ''));
            $phone = (strtolower($phoneRaw) === 'skip') ? '' : $phoneRaw;

            $passwordMode = strtolower(trim((string)($data['password'] ?? 'auto')));
            $isAuto = ($passwordMode === 'auto');
            $pin = str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

            $user = User::create([
                'name' => trim((string)($data['name'] ?? 'Staff Member')),
                'email' => $email,
                'password' => \Illuminate\Support\Facades\Hash::make($isAuto ? bin2hex(random_bytes(8)) : (string)$data['password']),
                'phone' => $phone,
                'address' => '',
                'two_factor_enabled' => 1,
                'pin_hash' => \Illuminate\Support\Facades\Hash::make($pin),
                'is_temp_password' => $isAuto ? 1 : 0,
                'is_first_login' => $isAuto ? 1 : 0,
            ]);
            $user->assignRole('staff');

            StaffDetail::create([
                'user_id' => $user->id,
                'staff_id' => $staffId,
                'position' => $position,
                'hourly_rate' => $hourlyRate,
                'hired_at' => now()->toDateString(),
                'pay_schedule' => $paySchedule,
                'next_pay_date' => $this->calcNextPayDateSimple($paySchedule),
                'is_active' => 1,
                'bonus' => 0,
                'debt' => 0,
                'reimbursement' => 0,
            ]);

            $emailed = false;
            $shownPin = $pin;
            if ($isAuto) {
                try {
                    app(\App\Http\Controllers\AdminControllers\UserController::class)->generateCredentials($user->id);
                    $emailed = true;
                    $shownPin = null;
                } catch (\Throwable $e) {
                    Log::warning('Telegram addstaff credential email failed: ' . $e->getMessage());
                }
            }

            try { ActivityLog::log('Staff Created (Telegram)', 'Created staff ' . $user->name . ' (' . $staffId . ')'); } catch (\Throwable $e) {}

            $user->load('staffDetail');
            return ['success' => true, 'user' => $user, 'pin' => $shownPin, 'emailed' => $emailed];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function createClientAccount($data)
    {
        try {
            $email = trim((string)($data['email'] ?? ''));
            if (User::where('email', $email)->exists()) {
                return ['success' => false, 'message' => "An account with email '{$email}' already exists."];
            }

            $passwordMode = strtolower(trim((string)($data['password'] ?? 'auto')));
            $isAuto = ($passwordMode === 'auto');
            $pin = str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $phoneRaw = trim((string)($data['phone'] ?? ''));
            $addressRaw = trim((string)($data['address'] ?? ''));

            $user = User::create([
                'name' => trim((string)($data['name'] ?? 'Client')),
                'email' => $email,
                'password' => \Illuminate\Support\Facades\Hash::make($isAuto ? bin2hex(random_bytes(8)) : (string)$data['password']),
                'phone' => (strtolower($phoneRaw) === 'skip') ? '' : $phoneRaw,
                'address' => (strtolower($addressRaw) === 'skip') ? '' : $addressRaw,
                'two_factor_enabled' => 1,
                'pin_hash' => \Illuminate\Support\Facades\Hash::make($pin),
                'is_temp_password' => $isAuto ? 1 : 0,
                'is_first_login' => $isAuto ? 1 : 0,
            ]);
            $user->assignRole('client');

            $emailed = false;
            $shownPin = $pin;
            if ($isAuto) {
                try {
                    app(\App\Http\Controllers\AdminControllers\UserController::class)->generateCredentials($user->id);
                    $emailed = true;
                    $shownPin = null;
                } catch (\Throwable $e) {
                    Log::warning('Telegram addclient credential email failed: ' . $e->getMessage());
                }
            }

            try { ActivityLog::log('User Created (Telegram)', 'Created client ' . $user->name . ' (#' . $user->id . ')'); } catch (\Throwable $e) {}

            return ['success' => true, 'user' => $user, 'pin' => $shownPin, 'emailed' => $emailed];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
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
