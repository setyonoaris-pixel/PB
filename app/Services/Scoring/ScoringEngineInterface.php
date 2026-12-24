<?php

namespace App\Services\Scoring;

interface ScoringEngineInterface
{
    public function systemName(): string;

    public function targetPoints(): int;

    public function intervalScoreThreshold(): int;

    /**
     * Calculate the outcome of a single rally.
     *
     * @param  'A'|'B'  $serverSide
     * @param  'A'|'B'  $rallyWinnerSide
     * @param  int|null  $target  Effective game target (e.g. classic setting 17/18).
     * @return array{
     *     score_a: int,
     *     score_b: int,
     *     point_awarded: bool,
     *     next_server_side: 'A'|'B',
     *     server_retained: bool,
     *     winner_side: 'A'|'B'|null,
     *     is_finished: bool,
     * }
     */
    public function applyRally(
        int $scoreA,
        int $scoreB,
        string $serverSide,
        string $rallyWinnerSide,
        ?int $target = null,
    ): array;

    /**
     * Determine whether either side has won the game with the given scores.
     *
     * @return 'A'|'B'|null
     */
    public function winnerSide(int $scoreA, int $scoreB, ?int $target = null): ?string;

    /**
     * Return which side is currently on game point, or null if neither is.
     *
     * @param  'A'|'B'  $serverSide
     * @return 'A'|'B'|null
     */
    public function gamePointSide(int $scoreA, int $scoreB, string $serverSide, ?int $target = null): ?string;
}
