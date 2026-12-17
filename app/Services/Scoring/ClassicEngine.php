<?php

namespace App\Services\Scoring;

class ClassicEngine implements ScoringEngineInterface
{
    public const TARGET_POINTS = 15;

    public const INTERVAL_THRESHOLD = 8;

    public function systemName(): string
    {
        return 'classic';
    }

    public function targetPoints(): int
    {
        return self::TARGET_POINTS;
    }

    public function intervalScoreThreshold(): int
    {
        return self::INTERVAL_THRESHOLD;
    }

    public function applyRally(
        int $scoreA,
        int $scoreB,
        string $serverSide,
        string $rallyWinnerSide,
    ): array {
        $serverRetained = $rallyWinnerSide === $serverSide;
        $pointAwarded = $serverRetained;

        if ($pointAwarded) {
            if ($serverSide === 'A') {
                $scoreA++;
            } else {
                $scoreB++;
            }
        }

        $winnerSide = $this->winnerSide($scoreA, $scoreB);

        return [
            'score_a' => $scoreA,
            'score_b' => $scoreB,
            'point_awarded' => $pointAwarded,
            'next_server_side' => $rallyWinnerSide,
            'server_retained' => $serverRetained,
            'winner_side' => $winnerSide,
            'is_finished' => $winnerSide !== null,
        ];
    }

    public function winnerSide(int $scoreA, int $scoreB): ?string
    {
        if ($scoreA >= self::TARGET_POINTS) {
            return 'A';
        }

        if ($scoreB >= self::TARGET_POINTS) {
            return 'B';
        }

        return null;
    }

    public function gamePointSide(int $scoreA, int $scoreB, string $serverSide): ?string
    {
        if ($this->winnerSide($scoreA, $scoreB) !== null) {
            return null;
        }

        if ($serverSide === 'A' && $scoreA === self::TARGET_POINTS - 1) {
            return 'A';
        }

        if ($serverSide === 'B' && $scoreB === self::TARGET_POINTS - 1) {
            return 'B';
        }

        return null;
    }
}
