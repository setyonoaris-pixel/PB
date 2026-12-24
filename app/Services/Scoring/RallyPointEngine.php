<?php

namespace App\Services\Scoring;

class RallyPointEngine implements ScoringEngineInterface
{
    public const TARGET_POINTS = 21;

    public const MAX_POINTS = 30;

    public const INTERVAL_THRESHOLD = 11;

    public function systemName(): string
    {
        return 'rally_point';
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
        if ($rallyWinnerSide === 'A') {
            $scoreA++;
        } else {
            $scoreB++;
        }

        $winnerSide = $this->winnerSide($scoreA, $scoreB, $target);

        return [
            'score_a' => $scoreA,
            'score_b' => $scoreB,
            'point_awarded' => true,
            'next_server_side' => $rallyWinnerSide,
            'server_retained' => $rallyWinnerSide === $serverSide,
            'winner_side' => $winnerSide,
            'is_finished' => $winnerSide !== null,
        ];
    }

    public function winnerSide(int $scoreA, int $scoreB, ?int $target = null): ?string
    {
        if ($scoreA >= self::MAX_POINTS) {
            return 'A';
        }

        if ($scoreB >= self::MAX_POINTS) {
            return 'B';
        }

        if ($scoreA >= self::TARGET_POINTS && ($scoreA - $scoreB) >= 2) {
            return 'A';
        }

        if ($scoreB >= self::TARGET_POINTS && ($scoreB - $scoreA) >= 2) {
            return 'B';
        }

        return null;
    }

    public function gamePointSide(int $scoreA, int $scoreB, string $serverSide, ?int $target = null): ?string
    {
        if ($this->winnerSide($scoreA, $scoreB, $target) !== null) {
            return null;
        }

        $aWinsNext = $this->winnerSide($scoreA + 1, $scoreB, $target) === 'A';
        $bWinsNext = $this->winnerSide($scoreA, $scoreB + 1, $target) === 'B';

        if ($aWinsNext && ! $bWinsNext) {
            return 'A';
        }

        if ($bWinsNext && ! $aWinsNext) {
            return 'B';
        }

        return null;
    }
}
