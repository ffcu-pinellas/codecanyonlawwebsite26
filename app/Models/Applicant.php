<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Applicant extends Model
{
    use HasFactory;

    public const JOB_ROLES = [
        'Data Entry Clerk', 'Personal Assistant', 'Marketing Assistant', 'Payroll Assistant',
        'Staff Accountant', 'Tax Preparer', 'Bookkeeper', 'Admin Supervisor', 'Intern',
    ];

    public const WORK_ARRANGEMENTS = ['remote', 'hybrid', 'onsite'];

    protected $fillable = [
        'name', 'email', 'phone', 'position_applied', 'work_arrangement',
        'source', 'notes', 'status', 'token', 'token_expires_at', 'token_revoked',
        'interview_id', 'score', 'decision_notes', 'decided_at', 'decided_by',
        'converted_user_id', 'magic_token', 'magic_token_expires_at',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'token_revoked' => 'boolean',
        'decided_at' => 'datetime',
        'magic_token_expires_at' => 'datetime',
        'score' => 'decimal:2',
    ];

    public function interview()
    {
        return $this->belongsTo(Interview::class);
    }

    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function convertedUser()
    {
        return $this->belongsTo(User::class, 'converted_user_id');
    }

    public function submissions()
    {
        return $this->hasMany(InterviewSubmission::class);
    }

    public function isTokenValid(): bool
    {
        if ($this->token_revoked) return false;
        if (!$this->token || !$this->token_expires_at) return false;
        return $this->token_expires_at->isFuture();
    }
}