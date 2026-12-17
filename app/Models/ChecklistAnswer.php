<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistAnswer extends Model
{
    protected $fillable = [
        'submission_id',
        'question_id',
        'answer_number',
        'answer_boolean',
        'remarks',
        'photo_path',
        'correction_note',
        'correction_photo_path',
        'corrected_by',
        'corrected_at',
        'result',
        'check_point',
        'key_check_point',
        'answer_type',
        'unit',
        'std_min',
        'std_max',
        'temp_max',
    ];

    protected $casts = [
        'answer_number' => 'decimal:2',
        'answer_boolean' => 'boolean',
        'remarks' => 'string',
        'correction_note' => 'string',
        'corrected_at' => 'datetime',
        'result' => 'string',
        'std_min' => 'decimal:2',
        'std_max' => 'decimal:2',
        'temp_max' => 'decimal:2',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ChecklistSubmission::class, 'submission_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ChecklistQuestion::class, 'question_id');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
