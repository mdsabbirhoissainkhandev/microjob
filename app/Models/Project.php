<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'title',
        'description',
        'category',
        'requirements',
        'reward_per_tester',
        'max_testers',
        'budget',
        'duration_days',
        'status',
        'moderation_status',
        'moderation_notes',
        'approved_by',
        'approved_at',
        'funded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'reward_per_tester' => 'integer',
            'max_testers' => 'integer',
            'budget' => 'integer',
            'duration_days' => 'integer',
            'approved_at' => 'datetime',
            'funded_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }
}
