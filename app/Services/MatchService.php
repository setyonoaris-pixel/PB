<?php

namespace App\Services;

use App\Models\BadmintonMatch;
use App\Models\Game;
use App\Models\Player;
use App\Models\Rally;
use App\Models\Team;
use App\Services\Scoring\ClassicEngine;
use App\Services\Scoring\RallyPointEngine;
use App\Services\Scoring\ScoringEngineInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class MatchService
{
    public function __construct(
        private readonly ServerResolver $serverResolver,
        private readonly RallyPointEngine $rallyPointEngine,
        private readonly ClassicEngine $classicEngine,
    ) {}

    public function engineFor(BadmintonMatch $match): ScoringEngineInterface
    {
        return $match->system === 'classic'
            ? $this->classicEngine
            : $this->rallyPointEngine;
    }

    /**
     * Create a new match with teams, players, and initial Game 1.
     */
    public function createMatch(array $data): BadmintonMatch
    {
        return DB::transaction(function () use ($data) {
            $firstServerSide = $data['first_server_side'] ?? 'A';

            $match = BadmintonMatch::create([
                'system' => $data['system'],
                'match_type' => $data['match_type'],
                'status' => 'ongoing',
                'current_game' => 1,
                'first_server_side' => $firstServerSide,
                'tournament_fixture_id' => $data['tournament_fixture_id'] ?? null,
            ]);

            $teamA = Team::create([
                'match_id' => $match->id,
                'side' => 'A',
                'name' => $data['team_a_name'] ?? null,
            ]);

            $teamB = Team::create([
                'match_id' => $match->id,
                'side' => 'B',
                'name' => $data['team_b_name'] ?? null,
            ]);

            $teamAPlayers = $this->createPlayersForTeam($teamA, $data['team_a_players']);
            $teamBPlayers = $this->createPlayersForTeam($teamB, $data['team_b_players']);

            $firstServerPlayerId = $firstServerSide === 'B'
                ? $teamBPlayers[0]->id
                : $teamAPlayers[0]->id;

            $this->createGame($match, 1, $firstServerPlayerId, $teamAPlayers, $teamBPlayers);

            return $match->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
        });
    }

    /**
     * Record a rally win for side 'A' or 'B'.
     */
    public function recordRally(BadmintonMatch $match, string $rallyWinnerSide): BadmintonMatch
    {
        return DB::transaction(function () use ($match, $rallyWinnerSide) {
            /** @var BadmintonMatch $lockedMatch */
            $lockedMatch = BadmintonMatch::with(['teams.players', 'games'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            if ($lockedMatch->status === 'finished') {
                throw new DomainException('Pertandingan sudah selesai.');
            }

            $game = $lockedMatch->activeGame();
            if (! $game || $game->is_finished) {
                throw new DomainException('Game saat ini sudah selesai. Lanjutkan ke game berikutnya.');
            }

            if ($game->setting_pending_at !== null) {
                throw new DomainException('Keputusan setting belum diambil untuk skor '.$game->setting_pending_at.'-'.$game->setting_pending_at.'.');
            }

            $engine = $this->engineFor($lockedMatch);
            $teamA = $lockedMatch->teamA();
            $teamB = $lockedMatch->teamB();

            $currentServerSide = $this->serverResolver->teamSideForPlayer(
                $lockedMatch,
                (int) $game->current_server_player_id
            );

            $serverScoreBefore = $game->scoreForSide($currentServerSide);
            $serviceSideBefore = $this->serverResolver->courtSideForPlayer($game, $currentServerSide, (int) $game->current_server_player_id)
                ?? $this->serverResolver->resolveServiceSide($serverScoreBefore);
            $receiverPlayer = $this->serverResolver->resolveCurrentReceiver($lockedMatch, $game);

            $scoreABefore = $game->score_a;
            $scoreBBefore = $game->score_b;
            $prevServerId = $game->current_server_player_id;
            $prevARight = $game->team_a_right_player_id;
            $prevALeft = $game->team_a_left_player_id;
            $prevBRight = $game->team_b_right_player_id;
            $prevBLeft = $game->team_b_left_player_id;
            $prevTeamALastServer = $game->team_a_last_server_player_id;
            $prevTeamBLastServer = $game->team_b_last_server_player_id;
            $prevServiceChances = (int) $game->service_chances_remaining;
            $prevSettingTarget = $game->setting_target;
            $prevSettingPendingAt = $game->setting_pending_at;
            $prevSettingPendingSide = $game->setting_pending_side;
            $prevSettingDecided13 = (bool) $game->setting_decided_13;
            $prevSettingDecided14 = (bool) $game->setting_decided_14;

            $effectiveTarget = $game->setting_target ?? $engine->targetPoints();

            $result = $engine->applyRally(
                $scoreABefore,
                $scoreBBefore,
                $currentServerSide,
                $rallyWinnerSide,
                $effectiveTarget,
            );

            if ($lockedMatch->system === 'classic' && $lockedMatch->isDouble()) {
                $nextPositions = $this->serverResolver->resolveAfterRallyClassicDoubles(
                    $lockedMatch,
                    $game,
                    $currentServerSide,
                    $result['server_retained'],
                    $prevServiceChances,
                );
            } else {
                $nextPositions = $this->serverResolver->resolveAfterRally(
                    $lockedMatch,
                    $game,
                    $currentServerSide,
                    $result['next_server_side'],
                    $result['server_retained'],
                    $result['score_a'],
                    $result['score_b'],
                );
            }

            $rallyWinnerTeam = $rallyWinnerSide === 'A' ? $teamA : $teamB;
            $gameWinnerTeamId = match ($result['winner_side']) {
                'A' => $teamA->id,
                'B' => $teamB->id,
                default => null,
            };

            $nextRallyNumber = ((int) $game->rallies()->max('rally_number')) + 1;

            Rally::create([
                'game_id' => $game->id,
                'rally_number' => $nextRallyNumber,
                'winner_team_id' => $rallyWinnerTeam->id,
                'server_player_id' => (int) $prevServerId,
                'receiver_player_id' => $receiverPlayer?->id,
                'server_side' => $serviceSideBefore,
                'point_awarded' => $result['point_awarded'],
                'score_a_before' => $scoreABefore,
                'score_b_before' => $scoreBBefore,
                'score_a_after' => $result['score_a'],
                'score_b_after' => $result['score_b'],
                'prev_server_player_id' => $prevServerId,
                'prev_team_a_right_player_id' => $prevARight,
                'prev_team_a_left_player_id' => $prevALeft,
                'prev_team_b_right_player_id' => $prevBRight,
                'prev_team_b_left_player_id' => $prevBLeft,
                'prev_team_a_last_server_player_id' => $prevTeamALastServer,
                'prev_team_b_last_server_player_id' => $prevTeamBLastServer,
                'prev_service_chances_remaining' => $prevServiceChances,
                'prev_setting_target' => $prevSettingTarget,
                'prev_setting_pending_at' => $prevSettingPendingAt,
                'prev_setting_pending_side' => $prevSettingPendingSide,
                'prev_setting_decided_13' => $prevSettingDecided13,
                'prev_setting_decided_14' => $prevSettingDecided14,
            ]);

            $settingFields = [
                'setting_target' => $game->setting_target,
                'setting_pending_at' => $game->setting_pending_at,
                'setting_pending_side' => $game->setting_pending_side,
                'setting_decided_13' => (bool) $game->setting_decided_13,
                'setting_decided_14' => (bool) $game->setting_decided_14,
            ];

            if ($lockedMatch->system === 'classic' && ! $result['is_finished']) {
                $settingFields = $this->evaluateSetting(
                    $scoreABefore,
                    $scoreBBefore,
                    $result['score_a'],
                    $result['score_b'],
                    $settingFields,
                );
            }

            $game->update([
                'score_a' => $result['score_a'],
                'score_b' => $result['score_b'],
                'is_finished' => $result['is_finished'],
                'winner_team_id' => $gameWinnerTeamId,
                'current_server_player_id' => $nextPositions['current_server_player_id'],
                'team_a_right_player_id' => $nextPositions['team_a_right_player_id'],
                'team_a_left_player_id' => $nextPositions['team_a_left_player_id'],
                'team_b_right_player_id' => $nextPositions['team_b_right_player_id'],
                'team_b_left_player_id' => $nextPositions['team_b_left_player_id'],
                'team_a_last_server_player_id' => $nextPositions['team_a_last_server_player_id'],
                'team_b_last_server_player_id' => $nextPositions['team_b_last_server_player_id'],
                'service_chances_remaining' => $nextPositions['service_chances_remaining'] ?? $game->service_chances_remaining,
                'setting_target' => $settingFields['setting_target'],
                'setting_pending_at' => $settingFields['setting_pending_at'],
                'setting_pending_side' => $settingFields['setting_pending_side'],
                'setting_decided_13' => $settingFields['setting_decided_13'],
                'setting_decided_14' => $settingFields['setting_decided_14'],
            ]);

            if ($result['is_finished']) {
                $lockedMatch->load('games');
                $winsA = $lockedMatch->games->where('winner_team_id', $teamA->id)->count();
                $winsB = $lockedMatch->games->where('winner_team_id', $teamB->id)->count();

                if ($winsA >= 2 || $winsB >= 2) {
                    $lockedMatch->update([
                        'status' => 'finished',
                        'winner_team_id' => $winsA >= 2 ? $teamA->id : $teamB->id,
                    ]);

                    if ($lockedMatch->tournament_fixture_id) {
                        app(TournamentService::class)->onMatchFinished($lockedMatch);
                    }
                }
            }

            return $lockedMatch->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
        });
    }

    /**
     * Apply the classic 13-13 / 14-14 setting rule after a rally.
     *
     * @param  array{setting_target: ?int, setting_pending_at: ?int, setting_pending_side: ?string, setting_decided_13: bool, setting_decided_14: bool}  $fields
     * @return array{setting_target: ?int, setting_pending_at: ?int, setting_pending_side: ?string, setting_decided_13: bool, setting_decided_14: bool}
     */
    private function evaluateSetting(int $scoreABefore, int $scoreBBefore, int $scoreAAfter, int $scoreBAfter, array $fields): array
    {
        if ($scoreAAfter === 13 && $scoreBAfter === 13 && ! $fields['setting_decided_13'] && $fields['setting_pending_at'] === null) {
            $fields['setting_pending_at'] = 13;
            $fields['setting_pending_side'] = $scoreABefore === 13 ? 'A' : 'B';
        }

        if (
            $scoreAAfter === 14
            && $scoreBAfter === 14
            && $fields['setting_target'] === null
            && ! $fields['setting_decided_14']
            && $fields['setting_pending_at'] === null
        ) {
            $fields['setting_pending_at'] = 14;
            $fields['setting_pending_side'] = $scoreABefore === 14 ? 'A' : 'B';
        }

        return $fields;
    }

    /**
     * Record the setting decision (accept or decline) for the active classic game.
     */
    public function decideSetting(BadmintonMatch $match, bool $enableSetting): BadmintonMatch
    {
        return DB::transaction(function () use ($match, $enableSetting) {
            /** @var BadmintonMatch $lockedMatch */
            $lockedMatch = BadmintonMatch::with(['teams.players', 'games'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            $game = $lockedMatch->activeGame();
            if (! $game || $game->is_finished) {
                throw new DomainException('Game aktif tidak ditemukan atau sudah selesai.');
            }

            if ($game->setting_pending_at === null) {
                throw new DomainException('Tidak ada keputusan setting yang tertunda.');
            }

            $at = (int) $game->setting_pending_at;

            if ($enableSetting) {
                $game->setting_target = $at === 13
                    ? ClassicEngine::SETTING_13_TARGET
                    : ClassicEngine::SETTING_14_TARGET;
            }

            if ($at === 13) {
                $game->setting_decided_13 = true;
            } else {
                $game->setting_decided_14 = true;
            }

            $game->setting_pending_at = null;
            $game->setting_pending_side = null;
            $game->save();

            return $lockedMatch->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
        });
    }

    /**
     * Advance from a finished game to the next game (2 or 3).
     */
    public function startNextGame(BadmintonMatch $match): BadmintonMatch
    {
        return DB::transaction(function () use ($match) {
            /** @var BadmintonMatch $lockedMatch */
            $lockedMatch = BadmintonMatch::with(['teams.players', 'games'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            if ($lockedMatch->status === 'finished') {
                throw new DomainException('Pertandingan sudah selesai.');
            }

            $currentGame = $lockedMatch->activeGame();
            if (! $currentGame || ! $currentGame->is_finished) {
                throw new DomainException('Game saat ini belum selesai.');
            }

            if ($lockedMatch->current_game >= 3) {
                throw new DomainException('Maksimal 3 game dalam satu pertandingan.');
            }

            $teamA = $lockedMatch->teamA();
            $teamB = $lockedMatch->teamB();
            $teamAPlayers = $teamA->players->values()->all();
            $teamBPlayers = $teamB->players->values()->all();

            // Previous game winner serves first in the next game (player position 1)
            $firstServerPlayerId = $currentGame->winner_team_id === $teamB->id
                ? $teamBPlayers[0]->id
                : $teamAPlayers[0]->id;

            $nextGameNumber = $lockedMatch->current_game + 1;
            $this->createGame($lockedMatch, $nextGameNumber, $firstServerPlayerId, $teamAPlayers, $teamBPlayers);

            $lockedMatch->update([
                'current_game' => $nextGameNumber,
            ]);

            return $lockedMatch->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
        });
    }

    /**
     * Undo the last rally (works even if the game or match just finished).
     */
    public function undoLastRally(BadmintonMatch $match): BadmintonMatch
    {
        return DB::transaction(function () use ($match) {
            /** @var BadmintonMatch $lockedMatch */
            $lockedMatch = BadmintonMatch::with(['teams.players', 'games'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            $game = $lockedMatch->activeGame();
            if (! $game) {
                throw new DomainException('Game aktif tidak ditemukan.');
            }

            $lastRally = $game->rallies()->reorder('rally_number', 'desc')->first();

            // If user just advanced to Game 2/3 (0 rallies) and hits Undo, roll back to previous game
            if (! $lastRally && $lockedMatch->current_game > 1) {
                $previousGameNumber = $lockedMatch->current_game - 1;
                $game->delete();
                $lockedMatch->update(['current_game' => $previousGameNumber]);
                $lockedMatch->load('games');
                $game = $lockedMatch->activeGame();
                $lastRally = $game?->rallies()->reorder('rally_number', 'desc')->first();
            }

            if (! $lastRally || ! $game) {
                throw new DomainException('Belum ada rally untuk di-undo.');
            }

            $engine = $this->engineFor($lockedMatch);
            $intervalThreshold = $engine->intervalScoreThreshold();
            $maxRestoredScore = max($lastRally->score_a_before, $lastRally->score_b_before);

            $game->update([
                'score_a' => $lastRally->score_a_before,
                'score_b' => $lastRally->score_b_before,
                'is_finished' => false,
                'winner_team_id' => null,
                'current_server_player_id' => $lastRally->prev_server_player_id,
                'team_a_right_player_id' => $lastRally->prev_team_a_right_player_id,
                'team_a_left_player_id' => $lastRally->prev_team_a_left_player_id,
                'team_b_right_player_id' => $lastRally->prev_team_b_right_player_id,
                'team_b_left_player_id' => $lastRally->prev_team_b_left_player_id,
                'team_a_last_server_player_id' => $lastRally->prev_team_a_last_server_player_id,
                'team_b_last_server_player_id' => $lastRally->prev_team_b_last_server_player_id,
                'service_chances_remaining' => $lastRally->prev_service_chances_remaining ?? $game->service_chances_remaining,
                'setting_target' => $lastRally->prev_setting_target,
                'setting_pending_at' => $lastRally->prev_setting_pending_at,
                'setting_pending_side' => $lastRally->prev_setting_pending_side,
                'setting_decided_13' => $lastRally->prev_setting_decided_13 ?? false,
                'setting_decided_14' => $lastRally->prev_setting_decided_14 ?? false,
                'sides_swapped_at_interval' => $maxRestoredScore >= $intervalThreshold
                    ? $game->sides_swapped_at_interval
                    : false,
            ]);

            $lastRally->delete();

            $wasFinished = $lockedMatch->status === 'finished';

            $lockedMatch->update([
                'status' => 'ongoing',
                'winner_team_id' => null,
            ]);

            if ($wasFinished && $lockedMatch->tournament_fixture_id) {
                app(TournamentService::class)->onMatchReopened($lockedMatch);
            }

            return $lockedMatch->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
        });
    }

    /**
     * Reset the entire match back to Game 1 (0-0).
     */
    public function resetMatch(BadmintonMatch $match): BadmintonMatch
    {
        return DB::transaction(function () use ($match) {
            /** @var BadmintonMatch $lockedMatch */
            $lockedMatch = BadmintonMatch::with(['teams.players', 'games'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            $lockedMatch->games()->delete();

            $teamA = $lockedMatch->teamA();
            $teamB = $lockedMatch->teamB();
            $teamAPlayers = $teamA->players->values()->all();
            $teamBPlayers = $teamB->players->values()->all();

            $firstServerPlayerId = $lockedMatch->first_server_side === 'B'
                ? $teamBPlayers[0]->id
                : $teamAPlayers[0]->id;

            $lockedMatch->update([
                'status' => 'ongoing',
                'current_game' => 1,
                'winner_team_id' => null,
            ]);

            if ($lockedMatch->tournament_fixture_id) {
                app(TournamentService::class)->onMatchReopened($lockedMatch);
            }

            $this->createGame($lockedMatch, 1, $firstServerPlayerId, $teamAPlayers, $teamBPlayers);

            return $lockedMatch->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
        });
    }

    /**
     * Acknowledge the Game 3 interval side swap.
     */
    public function acknowledgeSideSwap(BadmintonMatch $match): BadmintonMatch
    {
        $game = $match->activeGame();
        if ($game && $game->game_number === 3) {
            $game->update(['sides_swapped_at_interval' => true]);
        }

        return $match->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
    }

    /**
     * Set a specific player as the current server for the active game.
     */
    public function setServerPlayer(BadmintonMatch $match, int $playerId): BadmintonMatch
    {
        return DB::transaction(function () use ($match, $playerId) {
            /** @var BadmintonMatch $lockedMatch */
            $lockedMatch = BadmintonMatch::with(['teams.players', 'games'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            $game = $lockedMatch->activeGame();
            if (! $game || $game->is_finished) {
                throw new DomainException('Game aktif tidak ditemukan atau sudah selesai.');
            }

            $player = $lockedMatch->teamA->players->merge($lockedMatch->teamB->players)
                ->first(fn ($p) => $p->id === $playerId);

            if (! $player) {
                throw new DomainException('Pemain tidak ditemukan dalam pertandingan ini.');
            }

            $game->update(['current_server_player_id' => $playerId]);

            return $lockedMatch->fresh(['teams.players', 'games.rallies', 'winnerTeam']);
        });
    }

    /**
     * Build a structured state payload for Blade & JSON API responses.
     */
    public function buildScoreboardState(BadmintonMatch $match): array
    {
        $match->loadMissing(['teams.players', 'games.rallies.winnerTeam', 'games.rallies.serverPlayer', 'games.rallies.receiverPlayer', 'winnerTeam', 'tournamentFixture.tournament']);

        $engine = $this->engineFor($match);
        $teamA = $match->teamA();
        $teamB = $match->teamB();
        $activeGame = $match->activeGame();

        $winsA = $match->games->where('winner_team_id', $teamA->id)->count();
        $winsB = $match->games->where('winner_team_id', $teamB->id)->count();

        $serverPlayer = null;
        $serverTeamSide = 'A';
        $serviceSide = 'right';
        $receiverPlayer = null;
        $gamePointSide = null;
        $isMatchPoint = false;
        $shouldPromptSideSwap = false;

        if ($activeGame) {
            $allPlayers = $teamA->players->merge($teamB->players)->keyBy('id');
            $serverPlayer = $allPlayers->get($activeGame->current_server_player_id);

            if ($serverPlayer) {
                $serverTeamSide = $this->serverResolver->teamSideForPlayer($match, $serverPlayer->id);
                $serviceSide = $this->serverResolver->courtSideForPlayer($activeGame, $serverTeamSide, $serverPlayer->id)
                    ?? $this->serverResolver->resolveServiceSide($activeGame->scoreForSide($serverTeamSide));
                $receiverPlayer = $this->serverResolver->resolveCurrentReceiver($match, $activeGame);
            }

            $effectiveTarget = $activeGame->setting_target ?? $engine->targetPoints();
            $gamePointSide = $engine->gamePointSide($activeGame->score_a, $activeGame->score_b, $serverTeamSide, $effectiveTarget);
            if ($gamePointSide === 'A' && $winsA === 1) {
                $isMatchPoint = true;
            } elseif ($gamePointSide === 'B' && $winsB === 1) {
                $isMatchPoint = true;
            }

            if (
                $activeGame->game_number === 3
                && ! $activeGame->is_finished
                && ! $activeGame->sides_swapped_at_interval
                && max($activeGame->score_a, $activeGame->score_b) >= $engine->intervalScoreThreshold()
            ) {
                $shouldPromptSideSwap = true;
            }
        }

        $totalRalliesInMatch = $match->games->sum(fn (Game $g) => $g->rallies->count());

        $courtSidesSwapped = false;
        if ($activeGame) {
            // Game 2 flips sides from Game 1; Game 3 flips back and flips again at interval
            $courtSidesSwapped = $activeGame->game_number === 2
                || ($activeGame->game_number === 3 && $activeGame->sides_swapped_at_interval);
        }

        $allPlayersById = $teamA->players->merge($teamB->players)->keyBy('id');

        return [
            'match' => [
                'id' => $match->id,
                'system' => $match->system,
                'system_label' => $match->system === 'classic' ? 'Sistem Lama (15 Poin)' : 'Rally Point (21 Poin)',
                'match_type' => $match->match_type,
                'match_type_label' => $match->match_type === 'double' ? 'Ganda (2v2)' : 'Single (1v1)',
                'status' => $match->status,
                'current_game' => $match->current_game,
                'winner_team_id' => $match->winner_team_id,
                'winner_side' => $match->winner_team_id === $teamA->id
                    ? 'A'
                    : ($match->winner_team_id === $teamB->id ? 'B' : null),
                'winner_name' => $match->winnerTeam?->displayName(),
                'target_points' => $engine->targetPoints(),
                'interval_threshold' => $engine->intervalScoreThreshold(),
                'tournament' => $match->tournamentFixture?->tournament ? [
                    'id' => $match->tournamentFixture->tournament->id,
                    'name' => $match->tournamentFixture->tournament->name,
                    'format' => $match->tournamentFixture->tournament->format,
                    'url' => route('tournaments.show', $match->tournamentFixture->tournament),
                ] : null,
            ],
            'teams' => [
                'A' => [
                    'id' => $teamA->id,
                    'side' => 'A',
                    'name' => $teamA->displayName(),
                    'raw_name' => $teamA->name,
                    'games_won' => $winsA,
                    'players' => $teamA->players->map(fn (Player $p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'position' => $p->position,
                    ])->values()->all(),
                ],
                'B' => [
                    'id' => $teamB->id,
                    'side' => 'B',
                    'name' => $teamB->displayName(),
                    'raw_name' => $teamB->name,
                    'games_won' => $winsB,
                    'players' => $teamB->players->map(fn (Player $p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'position' => $p->position,
                    ])->values()->all(),
                ],
            ],
            'active_game' => $activeGame ? [
                'id' => $activeGame->id,
                'game_number' => $activeGame->game_number,
                'score_a' => $activeGame->score_a,
                'score_b' => $activeGame->score_b,
                'is_finished' => $activeGame->is_finished,
                'winner_team_id' => $activeGame->winner_team_id,
                'winner_side' => $activeGame->winner_team_id === $teamA->id
                    ? 'A'
                    : ($activeGame->winner_team_id === $teamB->id ? 'B' : null),
                'winner_name' => $activeGame->winner_team_id === $teamA->id
                    ? $teamA->displayName()
                    : ($activeGame->winner_team_id === $teamB->id ? $teamB->displayName() : null),
                'sides_swapped_at_interval' => $activeGame->sides_swapped_at_interval,
                'service_chances_remaining' => (int) $activeGame->service_chances_remaining,
                'setting_target' => $activeGame->setting_target,
                'setting_pending_at' => $activeGame->setting_pending_at,
                'setting_pending_side' => $activeGame->setting_pending_side,
                'court_positions' => [
                    'A_right' => $allPlayersById->get($activeGame->team_a_right_player_id)?->name,
                    'A_left' => $allPlayersById->get($activeGame->team_a_left_player_id)?->name,
                    'B_right' => $allPlayersById->get($activeGame->team_b_right_player_id)?->name,
                    'B_left' => $allPlayersById->get($activeGame->team_b_left_player_id)?->name,
                ],
            ] : null,
            'server' => [
                'player_id' => $serverPlayer?->id,
                'player_name' => $serverPlayer?->name,
                'team_side' => $serverTeamSide,
                'service_side' => $serviceSide,
                'service_side_label' => $serviceSide === 'right' ? 'KANAN' : 'KIRI',
            ],
            'receiver' => [
                'player_id' => $receiverPlayer?->id,
                'player_name' => $receiverPlayer?->name,
                'team_side' => $serverTeamSide === 'A' ? 'B' : 'A',
                'service_side' => $serviceSide,
                'service_side_label' => $serviceSide === 'right' ? 'KANAN' : 'KIRI',
            ],
            'indicators' => [
                'game_point_side' => $gamePointSide,
                'is_match_point' => $isMatchPoint,
                'should_prompt_setting' => $activeGame?->setting_pending_at !== null,
                'setting_pending_at' => $activeGame?->setting_pending_at,
                'setting_pending_side' => $activeGame?->setting_pending_side,
                'should_prompt_side_swap' => $shouldPromptSideSwap,
                'court_sides_swapped' => $courtSidesSwapped,
                'can_undo' => $totalRalliesInMatch > 0,
                'can_start_next_game' => $activeGame?->is_finished && $match->status !== 'finished' && $match->current_game < 3,
            ],
            'games_summary' => $match->games->map(fn (Game $g) => [
                'game_number' => $g->game_number,
                'score_a' => $g->score_a,
                'score_b' => $g->score_b,
                'is_finished' => $g->is_finished,
                'winner_side' => $g->winner_team_id === $teamA->id
                    ? 'A'
                    : ($g->winner_team_id === $teamB->id ? 'B' : null),
            ])->values()->all(),
            'rallies' => $activeGame
                ? $activeGame->rallies->sortByDesc('rally_number')->values()->map(fn (Rally $r) => [
                    'id' => $r->id,
                    'rally_number' => $r->rally_number,
                    'winner_side' => $r->winner_team_id === $teamA->id ? 'A' : 'B',
                    'winner_name' => $r->winner_team_id === $teamA->id ? $teamA->displayName() : $teamB->displayName(),
                    'server_name' => $r->serverPlayer?->name,
                    'receiver_name' => $r->receiverPlayer?->name,
                    'server_side' => $r->server_side,
                    'server_side_label' => $r->server_side === 'right' ? 'Kanan' : 'Kiri',
                    'point_awarded' => $r->point_awarded,
                    'score_a_after' => $r->score_a_after,
                    'score_b_after' => $r->score_b_after,
                    'time' => $r->created_at?->format('H:i:s'),
                ])->all()
                : [],
        ];
    }

    /**
     * @param  array<int, string>  $playerNames
     * @return array<int, Player>
     */
    private function createPlayersForTeam(Team $team, array $playerNames): array
    {
        $players = [];
        foreach (array_values($playerNames) as $index => $name) {
            $players[] = Player::create([
                'team_id' => $team->id,
                'name' => trim($name),
                'position' => $index + 1,
            ]);
        }

        return $players;
    }

    /**
     * @param  array<int, Player>  $teamAPlayers
     * @param  array<int, Player>  $teamBPlayers
     */
    private function createGame(
        BadmintonMatch $match,
        int $gameNumber,
        int $firstServerPlayerId,
        array $teamAPlayers,
        array $teamBPlayers,
    ): Game {
        return Game::create([
            'match_id' => $match->id,
            'game_number' => $gameNumber,
            'score_a' => 0,
            'score_b' => 0,
            'is_finished' => false,
            'current_server_player_id' => $firstServerPlayerId,
            'team_a_right_player_id' => $teamAPlayers[0]->id,
            'team_a_left_player_id' => $teamAPlayers[1]->id ?? null,
            'team_b_right_player_id' => $teamBPlayers[0]->id,
            'team_b_left_player_id' => $teamBPlayers[1]->id ?? null,
            'team_a_last_server_player_id' => null,
            'team_b_last_server_player_id' => null,
            'sides_swapped_at_interval' => false,
            'service_chances_remaining' => $match->system === 'classic' && $match->isDouble() ? 1 : 0,
            'setting_target' => null,
            'setting_pending_at' => null,
            'setting_pending_side' => null,
            'setting_decided_13' => false,
            'setting_decided_14' => false,
        ]);
    }
}
