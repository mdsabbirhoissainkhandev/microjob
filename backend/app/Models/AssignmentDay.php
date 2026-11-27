<?php

namespace App\Models;

use App\Enums\AssignmentDayStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'day_number',
        'scheduled_date',
        'status',
        'screenshot_path',
        'feedback',
        'reviewed_by',
        'reviewed_at',
        'review_feedback',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'scheduled_date' => 'date',
            'status' => AssignmentDayStatus::class,
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
