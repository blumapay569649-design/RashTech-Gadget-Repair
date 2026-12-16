<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 'feedbacks';

    protected $fillable = [
        'user_id', 'customer_id', 'repair_record_id', 'type', 'rating',
        'subject', 'message', 'status', 'reply', 'replied_by', 'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'replied_at' => 'datetime',
        ];
    }

    public const TYPES = ['inquiry', 'feedback', 'complaint'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function repair(): BelongsTo
    {
        return $this->belongsTo(RepairRecord::class, 'repair_record_id');
    }

    public function repliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function typeLabel(): string
    {
        return ucfirst($this->type);
    }
}
