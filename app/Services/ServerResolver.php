<?php

namespace App\Services;

use App\Models\BadmintonMatch;
use App\Models\Game;
use App\Models\Player;

class ServerResolver
{
    /**
     * Service court side is determined by the parity of the server's score:
     * even => right, odd => left.
     */
    public function resolveServiceSide(int $serverTeamScore): string
    {
        return ($serverTeamScore % 2 === 0) ? 'right' : 'left';
    }

    /**
     * Determine which team ('A'|'B') the given player belongs to.
     */
    public function teamSideForPlayer(BadmintonMatch $match, int $playerId): string
    {
        $teamA = $match->teamA();
        if ($teamA && $teamA->players->contains('id', $playerId)) {
            return 'A';
        }

        return 'B';
    }

    /**
     * Resolve the current receiver player based on the server's team, score, and court positions.
     */
    public function resolveCurrentReceiver(BadmintonMatch $match, Game $game): ?Player
    {
        if (! $game->current_server_player_id) {
            return null;
        }

        $serverSide = $this->teamSideForPlayer($match, $game->current_server_player_id);
        $serverScore = $game->scoreForSide($serverSide);
        $serviceSide = $this->resolveServiceSide($serverScore);

        $receiverTeam = $serverSide === 'A' ? $match->teamB() : $match->teamA();
        if (! $receiverTeam) {
            return null;
        }

        if (! $match->isDouble()) {
            return $receiverTeam->players->first();
        }

        $receiverSide = $receiverTeam->side;
        $receiverPlayerId = $this->playerIdAtCourtSide($game, $receiverSide, $serviceSide);

        return $receiverTeam->players->firstWhere('id', $receiverPlayerId)
            ?? $receiverTeam->players->first();
    }

    /**
     * Compute next server player ID and next doubles court positions after a rally.
     *
     * @return array{
     *     current_server_player_id: int,
     *     team_a_right_player_id: ?int,
     *     team_a_left_player_id: ?int,
     *     team_b_right_player_id: ?int,
     *     team_b_left_player_id: ?int,
     *     next_service_side: 'right'|'left',
     * }
     */
    public function resolveAfterRally(
        BadmintonMatch $match,
        Game $game,
        string $currentServerSide,
        string $nextServerSide,
        bool $serverRetained,
        int $nextScoreA,
        int $nextScoreB,
    ): array {
        $aRight = $game->team_a_right_player_id;
        $aLeft = $game->team_a_left_player_id;
        $bRight = $game->team_b_right_player_id;
        $bLeft = $game->team_b_left_player_id;

        $nextServerScore = $nextServerSide === 'A' ? $nextScoreA : $nextScoreB;
        $nextServiceSide = $this->resolveServiceSide($nextServerScore);

        if (! $match->isDouble()) {
            $nextTeam = $nextServerSide === 'A' ? $match->teamA() : $match->teamB();
            $nextServerPlayerId = (int) $nextTeam->players->first()->id;

            return [
                'current_server_player_id' => $nextServerPlayerId,
                'team_a_right_player_id' => $aRight,
                'team_a_left_player_id' => $aLeft,
                'team_b_right_player_id' => $bRight,
                'team_b_left_player_id' => $bLeft,
                'next_service_side' => $nextServiceSide,
            ];
        }

        if ($serverRetained) {
            if ($currentServerSide === 'A') {
                [$aRight, $aLeft] = [$aLeft, $aRight];
            } else {
                [$bRight, $bLeft] = [$bLeft, $bRight];
            }

            $nextServerPlayerId = (int) $game->current_server_player_id;
        } else {
            if ($nextServerSide === 'A') {
                $nextServerPlayerId = (int) ($nextServiceSide === 'right' ? $aRight : $aLeft);
            } else {
                $nextServerPlayerId = (int) ($nextServiceSide === 'right' ? $bRight : $bLeft);
            }
        }

        return [
            'current_server_player_id' => $nextServerPlayerId,
            'team_a_right_player_id' => $aRight,
            'team_a_left_player_id' => $aLeft,
            'team_b_right_player_id' => $bRight,
            'team_b_left_player_id' => $bLeft,
            'next_service_side' => $nextServiceSide,
        ];
    }

    public function playerIdAtCourtSide(Game $game, string $teamSide, string $courtSide): ?int
    {
        if ($teamSide === 'A') {
            return $courtSide === 'right' ? $game->team_a_right_player_id : $game->team_a_left_player_id;
        }

        return $courtSide === 'right' ? $game->team_b_right_player_id : $game->team_b_left_player_id;
    }
}
