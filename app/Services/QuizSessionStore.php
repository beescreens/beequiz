<?php

namespace App\Services;

use App\Models\QuizSession;

class QuizSessionStore
{
    public function generateCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (QuizSession::where('code', $code)->exists());

        return $code;
    }

    public function exists(string $code): bool
    {
        return QuizSession::where('code', $code)->exists();
    }

    /** @return array{session: QuizSession, ownerToken: string} */
    public function create(array $quiz, array $questions): array
    {
        $ownerToken = bin2hex(random_bytes(32));

        $session = QuizSession::create([
            'code' => $this->generateCode(),
            'owner_token_hash' => hash('sha256', $ownerToken),
            'quiz' => $quiz,
            'questions' => $questions,
            'status' => 'active',
            'responses' => [],
        ]);

        return [
            'session' => $session,
            'ownerToken' => $ownerToken,
        ];
    }

    public function hasValidOwnerToken(QuizSession $session, string $token): bool
    {
        $hash = $session->owner_token_hash;

        return is_string($hash) && hash_equals($hash, hash('sha256', $token));
    }

    public function find(string $code): ?QuizSession
    {
        return QuizSession::where('code', strtoupper($code))->first();
    }

    public function saveResponse(QuizSession $session, string $participantId, array $responses): void
    {
        $all = $session->responses ?? [];
        $all[$participantId] = $responses;
        $session->responses = $all;
        $session->save();
    }

    public function finish(QuizSession $session): void
    {
        $session->status = 'finished';
        $session->finished_at = now();
        $session->save();
    }
}
