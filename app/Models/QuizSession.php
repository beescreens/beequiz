<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizSession extends Model
{
    protected $fillable = [
        'code',
        'owner_token_hash',
        'quiz',
        'questions',
        'responses',
        'status',
        'finished_at',
    ];

    protected $casts = [
        'quiz' => 'array',
        'questions' => 'array',
        'responses' => 'array',
        'finished_at' => 'datetime',
    ];

    public function isFinished(): bool
    {
        return $this->status === 'finished';
    }
}
