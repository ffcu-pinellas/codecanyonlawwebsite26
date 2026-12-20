<?php

namespace App\Services;

use App\Models\ReadReceiptSetting;
use App\Models\StaffMessage;
use App\Models\User;

class ReadReceiptService
{
    /**
     * Whether the sender is allowed to see that the recipient has read their messages.
     * The recipient controls their global preference; the sender may override per contact.
     */
    public static function canShowReceipts(User $sender, User $recipient): bool
    {
        if (! $recipient->read_receipts_enabled) {
            return false;
        }

        $override = ReadReceiptSetting::where('sender_id', $sender->id)
            ->where('recipient_id', $recipient->id)
            ->first();

        return ! $override || (bool) $override->enabled;
    }

    /**
     * Mark a message as read by the recipient, recording read_at when receipts are on.
     */
    public static function markRead(StaffMessage $message, User $recipient): void
    {
        if ($message->read) {
            return;
        }

        $data = ['read' => true];

        if (self::canShowReceipts($message->sender, $recipient)) {
            $data['read_at'] = now();
        }

        $message->forceFill($data)->save();
    }
}