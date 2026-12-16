<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'branch_id', 'action', 'description'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
