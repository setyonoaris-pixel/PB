<?php

namespace Tests\Feature;

use App\Models\BadmintonMatch;
use App\Models\Tournament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_competition_and_knockout_menu_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Sistem Kompetisi')
            ->assertSee('Sistem Gugur');

        $this->get(route('tournaments.index', ['format' => 'competition']))
            ->assertOk()
            ->assertSee('Buat Turnamen Sistem Kompetisi');

        $this->get(route('tournaments.index', ['format' => 'knockout']))
            ->assertOk()
            ->assertSee('Buat Turnamen Sistem Gugur');
    }

    public function test_competition_round_robin_updates_standings_and_champion(): void
    {
        $response = $this->post(route('tournaments.store'), [
            'name' => 'Liga Internal',
            'format' => 'competition',
            'scoring_system' => 'rally_point',
            'match_type' => 'single',
            'participants' => [
                ['player_one' => 'Andi'],
                ['player_one' => 'Budi'],
                ['player_one' => 'Citra'],
            ],
        ]);

        $tournament = Tournament::with('fixtures')->firstOrFail();
        $response->assertRedirect(route('tournaments.show', $tournament));

        // 3 participants => 3 round-robin fixtures
        $this->assertCount(3, $tournament->fixtures);

        // Play all 3 fixtures: participant A wins each match 2-0 (21-0, 21-0)
        foreach ($tournament->fixtures as $fixture) {
            $startRes = $this->post(route('tournaments.fixtures.start', [$tournament, $fixture]));
            $fixture->refresh();
            $match = BadmintonMatch::findOrFail($fixture->badminton_match_id);
            $startRes->assertRedirect(route('scoreboard.show', $match));

            // Determine winner so Andi (seed 1) always wins, and Budi beats Citra
            $pA = $fixture->participantA;
            $pB = $fixture->participantB;
            $winnerSide = ($pA->seed < $pB->seed) ? 'A' : 'B';

            for ($i = 0; $i < 21; $i++) {
                $this->postJson(route('rallies.store', $match), ['winner_side' => $winnerSide])->assertOk();
            }
            $this->postJson(route('scoreboard.next-game', $match))->assertOk();
            for ($i = 0; $i < 21; $i++) {
                $this->postJson(route('rallies.store', $match), ['winner_side' => $winnerSide])->assertOk();
            }
        }

        $tournament->refresh();
        $this->assertSame('finished', $tournament->status);
        $this->assertSame('Andi', $tournament->winnerParticipant->player_one);

        $this->get(route('tournaments.show', $tournament))
            ->assertOk()
            ->assertSee('Juara Turnamen')
            ->assertSee('Andi');
    }

    public function test_knockout_bracket_with_bye_advances_winner_and_handles_undo(): void
    {
        $this->post(route('tournaments.store'), [
            'name' => 'Piala Gugur',
            'format' => 'knockout',
            'scoring_system' => 'rally_point',
            'match_type' => 'double',
            'participants' => [
                ['name' => 'Tim Satu', 'player_one' => 'A1', 'player_two' => 'A2'],
                ['name' => 'Tim Dua', 'player_one' => 'B1', 'player_two' => 'B2'],
                ['name' => 'Tim Tiga', 'player_one' => 'C1', 'player_two' => 'C2'],
            ],
        ])->assertRedirect();

        $tournament = Tournament::with('fixtures')->firstOrFail();

        // 3 participants -> bracket size 4 -> 2 fixtures in Round 1 (1 BYE) + 1 Final in Round 2
        $round1 = $tournament->fixtures->where('round', 1)->values();
        $final = $tournament->fixtures->where('round', 2)->firstOrFail();

        $this->assertCount(2, $round1);
        $this->assertTrue($round1[0]->is_bye);
        $this->assertSame($round1[0]->participant_a_id, $final->participant_a_id);
        $this->assertNull($final->participant_b_id);

        // Play Round 1 match #2 (Tim Dua vs Tim Tiga)
        $r1MatchFixture = $round1[1];
        $this->post(route('tournaments.fixtures.start', [$tournament, $r1MatchFixture]))->assertRedirect();
        $r1MatchFixture->refresh();
        $match1 = BadmintonMatch::findOrFail($r1MatchFixture->badminton_match_id);

        // Tim Dua (side A) wins 2-0
        for ($i = 0; $i < 21; $i++) {
            $this->postJson(route('rallies.store', $match1), ['winner_side' => 'A'])->assertOk();
        }
        $this->postJson(route('scoreboard.next-game', $match1))->assertOk();
        for ($i = 0; $i < 21; $i++) {
            $this->postJson(route('rallies.store', $match1), ['winner_side' => 'A'])->assertOk();
        }

        // Final now has Tim Satu (A) vs Tim Dua (B)
        $final->refresh();
        $this->assertSame('Tim Dua', $final->participantB->displayName());

        // Undo winning rally of Semifinal -> Final slot B clears cleanly!
        $this->postJson(route('rallies.undo', $match1))->assertOk();
        $final->refresh();
        $this->assertNull($final->participant_b_id);

        // Re-win Semifinal -> Final slot B fills again, then play Final
        $this->postJson(route('rallies.store', $match1), ['winner_side' => 'A'])->assertOk();
        $final->refresh();
        $this->assertNotNull($final->participant_b_id);

        $this->post(route('tournaments.fixtures.start', [$tournament, $final]))->assertRedirect();
        $final->refresh();
        $finalMatch = BadmintonMatch::findOrFail($final->badminton_match_id);

        // Tim Satu (side A) wins Final 2-0
        for ($i = 0; $i < 21; $i++) {
            $this->postJson(route('rallies.store', $finalMatch), ['winner_side' => 'A'])->assertOk();
        }
        $this->postJson(route('scoreboard.next-game', $finalMatch))->assertOk();
        for ($i = 0; $i < 21; $i++) {
            $this->postJson(route('rallies.store', $finalMatch), ['winner_side' => 'A'])->assertOk();
        }

        $tournament->refresh();
        $this->assertSame('finished', $tournament->status);
        $this->assertSame('Tim Satu', $tournament->winnerParticipant->displayName());
    }

    public function test_double_tournament_requires_second_player(): void
    {
        $response = $this->post(route('tournaments.store'), [
            'name' => 'Ganda Cup',
            'format' => 'knockout',
            'scoring_system' => 'rally_point',
            'match_type' => 'double',
            'participants' => [
                ['player_one' => 'A1', 'player_two' => ''],
                ['player_one' => 'B1', 'player_two' => 'B2'],
            ],
        ]);

        $response->assertSessionHasErrors('participants.0.player_two');
    }
}
