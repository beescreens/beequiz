<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class QuizUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public string $code,
        public string $status,
        public ?int $currentQuestion = null,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('quiz.'.$this->code)];
    }

    public function broadcastAs(): string
    {
        return 'quiz.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status,
            'currentQuestion' => $this->currentQuestion,
        ];
    }
}
