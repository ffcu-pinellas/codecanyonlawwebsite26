<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'phone', 'email', 'appointment_date',
        'service_type', 'service_type_other',
        'amount_bracket', 'amount_bracket_other',
        'urgency', 'urgency_other',
        'description', 'status',
    ];

    protected $casts = [
        'appointment_date' => 'datetime',
    ];
}
