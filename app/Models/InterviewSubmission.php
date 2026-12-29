<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InterviewSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'applicant_id', 'interview_id', 'answers', 'status',
        'started_at', 'submitted_at', 'score', 'reviewer_notes',
        'reviewed_by', 'reviewed_at', 'scores', 'pass_fail',
        'ip_address', 'user_agent', 'tab_switches',
    ];

    protected $casts = [
        'answers' => 'array',
        'scores' => 'array',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'score' => 'decimal:2',
        'tab_switches' => 'integer',
    ];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class);
    }

    public function interview()
    {
        return $this->belongsTo(Interview::class);
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}