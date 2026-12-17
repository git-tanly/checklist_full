<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistBuffetAnswer extends Model
{
    protected $fillable = [
        'buffet_check_id',
        'question_id',
        'answer_boolean',
        'remarks',
        'photo_path',
        'result',
        'check_point',
        'key_check_point',
        'sort_order',
    ];

    protected $casts = [
        'answer_boolean' => 'boolean',
        'result' => 'string',
        'sort_order' => 'integer',
    ];

    public function check(): BelongsTo
    {
        return $this->belongsTo(ChecklistBuffetCheck::class, 'buffet_check_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ChecklistQuestion::class, 'question_id');
    }
}
