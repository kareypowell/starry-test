<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Todo extends Model
{
    /** @use HasFactory<\Database\Factories\TodoFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'is_completed',
        'priority',
        'due_date',
    ];

    public function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'due_date' => 'datetime',
        ];
    }

    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    public function scopePending($query)
    {
        return $query->where('is_completed', false);
    }

    public function scopeByPriority($query)
    {
        return $query->orderBy('priority', 'desc');
    }

    public function getPriorityLabelAttribute(): string
    {
        return match ($this->priority) {
            3 => 'High',
            2 => 'Medium',
            default => 'Low',
        };
    }

    public function getPriorityColorAttribute(): string
    {
        return match ($this->priority) {
            3 => 'red',
            2 => 'yellow',
            default => 'gray',
        };
    }
}
