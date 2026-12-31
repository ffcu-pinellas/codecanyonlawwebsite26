<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItEquipment extends Model
{
    use HasFactory;

    protected $table = 'it_equipment';

    protected $fillable = [
        'name',
        'category',
        'serial_number',
        'asset_tag',
        'status',
        'assigned_to',
        'assigned_at',
        'acknowledged_at',
        'notes',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    public const STATUSES = [
        'available',
        'requested',
        'ordered',
        'pending_delivery',
        'assigned',
        'in_use',
        'returned',
        'maintenance',
        'repair',
        'lost',
        'retired',
        'decommissioned',
    ];
    public const CATEGORIES = ['laptop', 'desktop', 'monitor', 'phone', 'tablet', 'headset', 'peripheral', 'software', 'license', 'other'];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
