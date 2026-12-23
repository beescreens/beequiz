<?php

namespace Tests\Unit\Events;

use App\Enums\QuizStatus;
use App\Events\QuizUpdated;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use PHPUnit\Framework\TestCase;

class QuizUpdatedTest extends TestCase
{
    public function test_implements_should_broadcast_now(): void
    {
        $event = new QuizUpdated('QX7K2M', QuizStatus::Active->value, 0);

        $this->assertInstanceOf(ShouldBroadcastNow::class, $event);
    }

    public function test_broadcasts_on_public_quiz_channel_with_expected_event_name(): void
    {
        $event = new QuizUpdated('QX7K2M', QuizStatus::Active->value, 1);

        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(Channel::class, $channels[0]);
        $this->assertSame('quiz.QX7K2M', $channels[0]->name);
        $this->assertSame('quiz.updated', $event->broadcastAs());
    }

    public function test_broadcast_payload_contains_code_status_and_current_question(): void
    {
        $activeEvent = new QuizUpdated('ABC234', QuizStatus::Active->value, 2);
        $finishedEvent = new QuizUpdated('ABC234', QuizStatus::Finished->value, null);

        $this->assertSame([
            'code' => 'ABC234',
            'status' => 'active',
            'currentQuestion' => 2,
        ], $activeEvent->broadcastWith());

        $this->assertSame([
            'code' => 'ABC234',
            'status' => 'finished',
            'currentQuestion' => null,
        ], $finishedEvent->broadcastWith());
    }
}
