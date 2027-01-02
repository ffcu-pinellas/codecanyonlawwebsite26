<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkGroup extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'supervisor_user_id', 'status'];

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_user_id');
    }

    public function members()
    {
        return $this->hasMany(WorkGroupMember::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'work_group_members', 'work_group_id', 'user_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(WorkGroupMessage::class)->orderBy('created_at', 'asc');
    }
}

class WorkGroupMember extends Model
{
    use HasFactory;

    protected $fillable = ['work_group_id', 'user_id', 'role', 'last_read_at'];

    protected $casts = ['last_read_at' => 'datetime'];

    public function group()
    {
        return $this->belongsTo(WorkGroup::class, 'work_group_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

class WorkGroupMessage extends Model
{
    use HasFactory;

    protected $table = 'work_group_messages';

    protected $fillable = ['work_group_id', 'user_id', 'message', 'file', 'file_name'];

    public function group()
    {
        return $this->belongsTo(WorkGroup::class, 'work_group_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
