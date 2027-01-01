<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmploymentLetter extends Model
{
    use HasFactory;

    protected $table = 'employment_letters';

    protected $fillable = [
        'applicant_id',
        'user_id',
        'template_id',
        'title',
        'body',
        'status',
        'signature_data',
        'signed_name',
        'signed_ip',
        'signed_at',
        'sent_at',
        'created_by',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function template()
    {
        return $this->belongsTo(OfferTemplate::class, 'template_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
