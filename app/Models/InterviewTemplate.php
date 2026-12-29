<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InterviewTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'instructions', 'questions', 'role_target', 'stage',
        'pass_threshold', 'max_attempts', 'status', 'created_by',
    ];

    protected $casts = [
        'questions' => 'array',
        'pass_threshold' => 'integer',
        'max_attempts' => 'integer',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function interviews()
    {
        return $this->hasMany(Interview::class, 'template_id');
    }
}