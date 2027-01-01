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
        'tracking_number',
        'carrier',
        'expected_delivery_at',
        'asset_tag',
        'status',
        'assigned_to',
        'applicant_id',
        'assigned_at',
        'acknowledged_at',
        'notes',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'expected_delivery_at' => 'date',
    ];

    public const STATUSES = [
        'available',
        'preparing',
        'requested',
        'ordered',
        'pending_delivery',
        'shipped',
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

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id');
    }
}
