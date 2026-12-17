<?php

namespace App\Services;

use App\Models\BadmintonMatch;
use App\Models\Tournament;
use App\Models\TournamentFixture;
use App\Models\TournamentParticipant;
use DomainException;
use Illuminate\Support\Facades\DB;

class TournamentService
{
    public function createTournament(array $data): Tournament
    {
        return DB::transaction(function () use ($data) {
            $tournament = Tournament::create([
                'name' => trim($data['name']),
                'format' => $data['format'],
                'scoring_system' => $data['scoring_system'],
                'match_type' => $data['match_type'],
                'status' => 'ongoing',
            ]);

            $rawParticipants = array_values($data['participants']);
            if (! empty($data['shuffle'])) {
                shuffle($rawParticipants);
            }

            $participants = [];
            foreach ($rawParticipants as $index => $item) {
                $participants[] = TournamentParticipant::create([
                    'tournament_id' => $tournament->id,
                    'name' => filled($item['name'] ?? null) ? trim($item['name']) : null,
                    'player_one' => trim($item['player_one']),
                    'player_two' => $data['match_type'] === 'double' && filled($item['player_two'] ?? null)
                        ? trim($item['player_two'])
                        : null,
                    'seed' => $index + 1,
                ]);
            }

            if ($tournament->isCompetition()) {
                $this->generateCompetitionFixtures($tournament, $participants);
            } else {
                $this->generateKnockoutFixtures($tournament, $participants);
            }

            return $tournament->fresh(['participants', 'fixtures.participantA', 'fixtures.participantB']);
        });
    }

    public function startOrGetFixtureMatch(TournamentFixture $fixture): BadmintonMatch
    {
        if ($fixture->badminton_match_id) {
            $existing = BadmintonMatch::find($fixture->badminton_match_id);
            if ($existing) {
                return $existing;
            }
        }

        if ($fixture->is_bye) {
            throw new DomainException('Pertandingan BYE tidak perlu dimainkan.');
        }

        if (! $fixture->participant_a_id || ! $fixture->participant_b_id) {
            throw new DomainException('Peserta pertandingan belum lengkap.');
        }

        $fixture->loadMissing(['tournament', 'participantA', 'participantB']);
        $tournament = $fixture->tournament;
        $participantA = $fixture->participantA;
        $participantB = $fixture->participantB;

        /** @var MatchService $matchService */
        $matchService = app(MatchService::class);

        $match = $matchService->createMatch([
            'system' => $tournament->scoring_system,
            'match_type' => $tournament->match_type,
            'team_a_name' => $participantA->displayName(),
            'team_b_name' => $participantB->displayName(),
            'team_a_players' => $participantA->playerNames(),
            'team_b_players' => $participantB->playerNames(),
            'first_server_side' => 'A',
            'tournament_fixture_id' => $fixture->id,
        ]);

        $fixture->update(['badminton_match_id' => $match->id]);

        return $match;
    }

    public function onMatchFinished(BadmintonMatch $match): void
    {
        if (! $match->tournament_fixture_id || ! $match->winner_team_id) {
            return;
        }

        $fixture = TournamentFixture::with('tournament')->find($match->tournament_fixture_id);
        if (! $fixture) {
            return;
        }

        $match->loadMissing('teams');
        $teamA = $match->teamA();
        $winnerParticipantId = $match->winner_team_id === $teamA?->id
            ? $fixture->participant_a_id
            : $fixture->participant_b_id;

        $fixture->update(['winner_participant_id' => $winnerParticipantId]);

        $tournament = $fixture->tournament;
        if ($tournament->isKnockout()) {
            if ($fixture->next_fixture_id) {
                $nextFixture = TournamentFixture::find($fixture->next_fixture_id);
                if ($nextFixture) {
                    $column = $fixture->next_fixture_slot === 'B' ? 'participant_b_id' : 'participant_a_id';
                    $nextFixture->update([$column => $winnerParticipantId]);
                }
            } else {
                $tournament->update([
                    'status' => 'finished',
                    'winner_participant_id' => $winnerParticipantId,
                ]);
            }

            return;
        }

        // Competition: check if all fixtures are completed
        $unfinishedCount = $tournament->fixtures()->whereNull('winner_participant_id')->count();
        if ($unfinishedCount === 0) {
            $standings = $this->computeCompetitionStandings($tournament);
            $championId = $standings[0]['participant']->id ?? null;

            $tournament->update([
                'status' => 'finished',
                'winner_participant_id' => $championId,
            ]);
        }
    }

    public function onMatchReopened(BadmintonMatch $match): void
    {
        if (! $match->tournament_fixture_id) {
            return;
        }

        $fixture = TournamentFixture::with('tournament')->find($match->tournament_fixture_id);
        if (! $fixture) {
            return;
        }

        $fixture->update(['winner_participant_id' => null]);

        $tournament = $fixture->tournament;
        $tournament->update([
            'status' => 'ongoing',
            'winner_participant_id' => null,
        ]);

        if ($tournament->isKnockout() && $fixture->next_fixture_id) {
            $nextFixture = TournamentFixture::with('badmintonMatch.games.rallies')->find($fixture->next_fixture_id);
            if ($nextFixture && $nextFixture->winner_participant_id === null) {
                $nextMatch = $nextFixture->badmintonMatch;
                $nextHasRallies = $nextMatch && $nextMatch->games->sum(fn ($g) => $g->rallies->count()) > 0;

                if (! $nextHasRallies) {
                    if ($nextMatch) {
                        $nextFixture->update(['badminton_match_id' => null]);
                        $nextMatch->delete();
                    }

                    $column = $fixture->next_fixture_slot === 'B' ? 'participant_b_id' : 'participant_a_id';
                    $nextFixture->update([$column => null]);
                }
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function computeCompetitionStandings(Tournament $tournament): array
    {
        $tournament->loadMissing([
            'participants',
            'fixtures.badmintonMatch.teams',
            'fixtures.badmintonMatch.games',
        ]);

        $rows = [];
        foreach ($tournament->participants as $participant) {
            $rows[$participant->id] = [
                'participant' => $participant,
                'played' => 0,
                'won' => 0,
                'lost' => 0,
                'sets_won' => 0,
                'sets_lost' => 0,
                'set_diff' => 0,
                'score_for' => 0,
                'score_against' => 0,
                'score_diff' => 0,
                'points' => 0,
            ];
        }

        foreach ($tournament->fixtures as $fixture) {
            if (! $fixture->winner_participant_id || ! $fixture->participant_a_id || ! $fixture->participant_b_id) {
                continue;
            }

            $idA = $fixture->participant_a_id;
            $idB = $fixture->participant_b_id;

            $rows[$idA]['played']++;
            $rows[$idB]['played']++;

            if ($fixture->winner_participant_id === $idA) {
                $rows[$idA]['won']++;
                $rows[$idA]['points'] += 3;
                $rows[$idB]['lost']++;
            } else {
                $rows[$idB]['won']++;
                $rows[$idB]['points'] += 3;
                $rows[$idA]['lost']++;
            }

            $match = $fixture->badmintonMatch;
            if ($match) {
                $teamAId = $match->teamA()?->id;
                foreach ($match->games as $game) {
                    $rows[$idA]['score_for'] += $game->score_a;
                    $rows[$idA]['score_against'] += $game->score_b;
                    $rows[$idB]['score_for'] += $game->score_b;
                    $rows[$idB]['score_against'] += $game->score_a;

                    if ($game->is_finished && $game->winner_team_id) {
                        if ($game->winner_team_id === $teamAId) {
                            $rows[$idA]['sets_won']++;
                            $rows[$idB]['sets_lost']++;
                        } else {
                            $rows[$idB]['sets_won']++;
                            $rows[$idA]['sets_lost']++;
                        }
                    }
                }
            }
        }

        foreach ($rows as &$row) {
            $row['set_diff'] = $row['sets_won'] - $row['sets_lost'];
            $row['score_diff'] = $row['score_for'] - $row['score_against'];
        }
        unset($row);

        $list = array_values($rows);
        usort($list, function (array $a, array $b): int {
            return [$b['points'], $b['set_diff'], $b['score_diff'], $b['score_for'], $a['participant']->seed]
                <=> [$a['points'], $a['set_diff'], $a['score_diff'], $a['score_for'], $b['participant']->seed];
        });

        return $list;
    }

    public function knockoutRoundLabel(int $round, int $totalRounds): string
    {
        return match ($totalRounds - $round) {
            0 => 'Final',
            1 => 'Semifinal',
            2 => 'Perempat Final',
            3 => 'Babak 16 Besar',
            default => 'Babak '.$round,
        };
    }

    /**
     * Berger round-robin fixture generator.
     *
     * @param  array<int, TournamentParticipant>  $participants
     */
    private function generateCompetitionFixtures(Tournament $tournament, array $participants): void
    {
        $ids = array_map(fn (TournamentParticipant $p) => $p->id, $participants);
        if (count($ids) % 2 !== 0) {
            $ids[] = null;
        }

        $m = count($ids);
        $rounds = $m - 1;
        $half = (int) ($m / 2);

        for ($round = 1; $round <= $rounds; $round++) {
            $order = 1;
            for ($i = 0; $i < $half; $i++) {
                $a = $ids[$i];
                $b = $ids[$m - 1 - $i];

                if ($a !== null && $b !== null) {
                    TournamentFixture::create([
                        'tournament_id' => $tournament->id,
                        'round' => $round,
                        'match_order' => $order++,
                        'participant_a_id' => $round % 2 === 0 ? $b : $a,
                        'participant_b_id' => $round % 2 === 0 ? $a : $b,
                    ]);
                }
            }

            $last = array_pop($ids);
            array_splice($ids, 1, 0, [$last]);
        }
    }

    /**
     * Single-elimination knockout bracket generator with automatic BYE advancement.
     *
     * @param  array<int, TournamentParticipant>  $participants
     */
    private function generateKnockoutFixtures(Tournament $tournament, array $participants): void
    {
        $count = count($participants);
        $bracketSize = 2;
        while ($bracketSize < $count) {
            $bracketSize *= 2;
        }

        $totalRounds = (int) log($bracketSize, 2);

        /** @var array<int, array<int, TournamentFixture>> $fixturesByRound */
        $fixturesByRound = [];

        for ($round = 1; $round <= $totalRounds; $round++) {
            $matchesInRound = (int) ($bracketSize / (2 ** $round));
            $fixturesByRound[$round] = [];

            for ($order = 1; $order <= $matchesInRound; $order++) {
                $fixturesByRound[$round][$order] = TournamentFixture::create([
                    'tournament_id' => $tournament->id,
                    'round' => $round,
                    'match_order' => $order,
                ]);
            }
        }

        for ($round = 1; $round < $totalRounds; $round++) {
            foreach ($fixturesByRound[$round] as $order => $fixture) {
                $nextOrder = (int) ceil($order / 2);
                $nextSlot = ($order % 2 === 1) ? 'A' : 'B';

                $fixture->update([
                    'next_fixture_id' => $fixturesByRound[$round + 1][$nextOrder]->id,
                    'next_fixture_slot' => $nextSlot,
                ]);
            }
        }

        $byes = $bracketSize - $count;
        $matchesInRound1 = (int) ($bracketSize / 2);
        $participantIndex = 0;

        for ($order = 1; $order <= $matchesInRound1; $order++) {
            $fixture = $fixturesByRound[1][$order];
            $pA = $participants[$participantIndex++];

            if (($order - 1) < $byes) {
                $fixture->update([
                    'participant_a_id' => $pA->id,
                    'participant_b_id' => null,
                    'is_bye' => true,
                    'winner_participant_id' => $pA->id,
                ]);

                if ($fixture->next_fixture_id) {
                    $nextFixture = TournamentFixture::find($fixture->next_fixture_id);
                    if ($nextFixture) {
                        $column = $fixture->next_fixture_slot === 'B' ? 'participant_b_id' : 'participant_a_id';
                        $nextFixture->update([$column => $pA->id]);
                    }
                }
            } else {
                $pB = $participants[$participantIndex++];
                $fixture->update([
                    'participant_a_id' => $pA->id,
                    'participant_b_id' => $pB->id,
                    'is_bye' => false,
                ]);
            }
        }
    }
}
