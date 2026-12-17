<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistSubmissionRevision extends Model
{
    protected $fillable = [
        'submission_id',
        'restaurant_id',
        'section_id',
        'employee_id',
        'session_type',
        'date',
        'status',
        'verified_by',
        'verified_at',
        'verification_note',
        'submitted_at',
        'rejected_at',
    ];

    protected $casts = [
        'date' => 'date',
        'verified_at' => 'datetime',
        'submitted_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ChecklistSubmission::class, 'submission_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ChecklistSection::class, 'section_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ChecklistSubmissionRevisionAnswer::class, 'revision_id');
    }

    public function scopeForRestaurant(Builder $query, int|string $restaurantId): Builder
    {
        return $query->where('restaurant_id', $restaurantId);
    }
}
