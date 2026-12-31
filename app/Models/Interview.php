<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Interview extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'instructions', 'questions', 'status', 'created_by', 'reviewer_id',
        'template_id', 'stage', 'max_attempts', 'attempts_used', 'resume_token',
    ];

    protected $casts = [
        'questions' => 'array',
        'max_attempts' => 'integer',
        'attempts_used' => 'integer',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function template()
    {
        return $this->belongsTo(InterviewTemplate::class, 'template_id');
    }

    public function submissions()
    {
        return $this->hasMany(InterviewSubmission::class);
    }

    public function applicants()
    {
        return $this->hasMany(Applicant::class);
    }
}