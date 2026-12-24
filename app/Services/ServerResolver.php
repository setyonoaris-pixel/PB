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
     * Determine which court side ('right'|'left') a player occupies within their team.
     * Returns null when the player is not found on either court of the team.
     */
    public function courtSideForPlayer(Game $game, string $teamSide, int $playerId): ?string
    {
        if ($teamSide === 'A') {
            if ((int) $game->team_a_right_player_id === $playerId) {
                return 'right';
            }
            if ((int) $game->team_a_left_player_id === $playerId) {
                return 'left';
            }
            return null;
        }

        if ((int) $game->team_b_right_player_id === $playerId) {
            return 'right';
        }
        if ((int) $game->team_b_left_player_id === $playerId) {
            return 'left';
        }
        return null;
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
        // Gunakan posisi aktual server di lapangan agar service side yang ditampilkan
        // konsisten dengan pemain yang benar-benar melayani (khususnya pada rotasi ganda).
        $serviceSide = $this->courtSideForPlayer($game, $serverSide, (int) $game->current_server_player_id)
            ?? $this->resolveServiceSide($serverScore);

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
     * Classic doubles rotation per old Laws of Badminton (Law 11):
     * - A side has two service chances per turn (first turn of a game only one).
     * - If server wins, same server serves again from alternate court (players swap).
     * - If server loses and chances remain, partner serves from the other court.
     * - If partner loses, service passes to opponents; their right-court player serves.
     */
    public function resolveAfterRallyClassicDoubles(
        BadmintonMatch $match,
        Game $game,
        string $currentServerSide,
        bool $serverRetained,
        int $serviceChancesRemaining,
    ): array {
        $aRight = $game->team_a_right_player_id;
        $aLeft = $game->team_a_left_player_id;
        $bRight = $game->team_b_right_player_id;
        $bLeft = $game->team_b_left_player_id;

        $prevServerId = (int) $game->current_server_player_id;
        $nextServerSide = $currentServerSide;
        $nextServerPlayerId = $prevServerId;
        $nextChances = $serviceChancesRemaining;

        $currentTeamALastServer = (int) $game->team_a_last_server_player_id;
        $currentTeamBLastServer = (int) $game->team_b_last_server_player_id;

        if ($serverRetained) {
            // Swap serving side's players; same server serves from alternate court.
            if ($currentServerSide === 'A') {
                [$aRight, $aLeft] = [$aLeft, $aRight];
            } else {
                [$bRight, $bLeft] = [$bLeft, $bRight];
            }
            $nextServerPlayerId = $prevServerId;
        } else {
            if ($serviceChancesRemaining > 1) {
                // Partner serves from the other court; no swap.
                if ($currentServerSide === 'A') {
                    $partnerId = $prevServerId === (int) $aRight ? (int) $aLeft : (int) $aRight;
                } else {
                    $partnerId = $prevServerId === (int) $bRight ? (int) $bLeft : (int) $bRight;
                }
                $nextServerPlayerId = $partnerId;
                $nextChances = $serviceChancesRemaining - 1;
            } else {
                // Service passes to opponents: their right-court player serves.
                $nextServerSide = $currentServerSide === 'A' ? 'B' : 'A';
                $nextServerPlayerId = $nextServerSide === 'A' ? (int) $aRight : (int) $bRight;
                $nextChances = 2;
            }
        }

        // Record last server for the side that just served.
        if ($currentServerSide === 'A') {
            $currentTeamALastServer = $prevServerId;
        } else {
            $currentTeamBLastServer = $prevServerId;
        }

        $nextServiceSide = $nextServerSide === 'A'
            ? ($nextServerPlayerId === (int) $aRight ? 'right' : 'left')
            : ($nextServerPlayerId === (int) $bRight ? 'right' : 'left');

        return [
            'current_server_player_id' => $nextServerPlayerId,
            'team_a_right_player_id' => $aRight,
            'team_a_left_player_id' => $aLeft,
            'team_b_right_player_id' => $bRight,
            'team_b_left_player_id' => $bLeft,
            'team_a_last_server_player_id' => $currentTeamALastServer,
            'team_b_last_server_player_id' => $currentTeamBLastServer,
            'service_chances_remaining' => $nextChances,
            'next_service_side' => $nextServiceSide,
            'next_server_side' => $nextServerSide,
        ];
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
     *     team_a_last_server_player_id: ?int,
     *     team_b_last_server_player_id: ?int,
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

        $prevServerId = (int) $game->current_server_player_id;
        $currentTeamALastServer = (int) $game->team_a_last_server_player_id;
        $currentTeamBLastServer = (int) $game->team_b_last_server_player_id;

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
                'team_a_last_server_player_id' => $currentServerSide === 'A' ? $prevServerId : $currentTeamALastServer,
                'team_b_last_server_player_id' => $currentServerSide === 'B' ? $prevServerId : $currentTeamBLastServer,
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
                $lastServer = $currentTeamALastServer;
                if ($lastServer > 0) {
                    // Servis kembali ke Tim A: layani pasangan (bukan pemain yang sama yang baru saja hilang servis).
                    $nextServerPlayerId = (int) ($lastServer === $aRight ? $aLeft : $aRight);
                } else {
                    $nextServerPlayerId = (int) ($nextServiceSide === 'right' ? $aRight : $aLeft);
                }
            } else {
                $lastServer = $currentTeamBLastServer;
                if ($lastServer > 0) {
                    $nextServerPlayerId = (int) ($lastServer === $bRight ? $bLeft : $bRight);
                } else {
                    $nextServerPlayerId = (int) ($nextServiceSide === 'right' ? $bRight : $bLeft);
                }
            }
        }

        // Tim yang baru saja melayani mencatat last server-nya; tim yang menerima servis mencatat server barunya.
        $nextTeamALastServer = $currentTeamALastServer;
        $nextTeamBLastServer = $currentTeamBLastServer;
        if ($currentServerSide === 'A') {
            $nextTeamALastServer = $prevServerId;
        } else {
            $nextTeamBLastServer = $prevServerId;
        }
        if ($nextServerSide === 'A') {
            $nextTeamALastServer = $nextServerPlayerId;
        } else {
            $nextTeamBLastServer = $nextServerPlayerId;
        }

        return [
            'current_server_player_id' => $nextServerPlayerId,
            'team_a_right_player_id' => $aRight,
            'team_a_left_player_id' => $aLeft,
            'team_b_right_player_id' => $bRight,
            'team_b_left_player_id' => $bLeft,
            'team_a_last_server_player_id' => $nextTeamALastServer,
            'team_b_last_server_player_id' => $nextTeamBLastServer,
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
