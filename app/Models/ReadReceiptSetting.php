<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReadReceiptSetting extends Model
{
    protected $table = 'read_receipt_settings';

    protected $fillable = [
        'sender_id',
        'recipient_id',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];
}