<?php

namespace App\Services\Scoring;

class ClassicEngine implements ScoringEngineInterface
{
    public const TARGET_POINTS = 15;

    public const SETTING_13_TARGET = 18;

    public const SETTING_14_TARGET = 17;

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
        ?int $target = null,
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

        $winnerSide = $this->winnerSide($scoreA, $scoreB, $target);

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

    public function winnerSide(int $scoreA, int $scoreB, ?int $target = null): ?string
    {
        $targetPoints = $target ?? self::TARGET_POINTS;

        if ($scoreA >= $targetPoints) {
            return 'A';
        }

        if ($scoreB >= $targetPoints) {
            return 'B';
        }

        return null;
    }

    public function gamePointSide(int $scoreA, int $scoreB, string $serverSide, ?int $target = null): ?string
    {
        if ($this->winnerSide($scoreA, $scoreB, $target) !== null) {
            return null;
        }

        $targetPoints = $target ?? self::TARGET_POINTS;

        if ($serverSide === 'A' && $scoreA === $targetPoints - 1) {
            return 'A';
        }

        if ($serverSide === 'B' && $scoreB === $targetPoints - 1) {
            return 'B';
        }

        return null;
    }
}
