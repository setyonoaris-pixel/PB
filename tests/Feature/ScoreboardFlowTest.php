<?php

namespace Tests\Feature;

use App\Models\BadmintonMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoreboardFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_page_loads_and_creates_single_rally_point_match(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Mulai Pertandingan Baru')
            ->assertSee('1. Sistem Penilaian')
            ->assertSee('2. Tipe Pertandingan')
            ->assertSee('Next')
            ->assertDontSee('3. Data Tim');

        $this->get('/matches/setup/players?system=classic&match_type=single')
            ->assertOk()
            ->assertSee('3. Data Pemain')
            ->assertDontSee('Nama Tim (opsional)');

        $this->get('/matches/setup/players?system=classic&match_type=double')
            ->assertOk()
            ->assertSee('3. Data Tim')
            ->assertSee('Nama Tim (opsional)')
            ->assertSee('4. Server Pertama (Game 1)')
            ->assertSee('Sistem Lama (15 Poin)')
            ->assertSee('Ganda (2 vs 2)')
            ->assertSee('Kembali');

        $response = $this->post('/matches', [
            'system' => 'rally_point',
            'match_type' => 'single',
            'team_a_name' => 'Merah',
            'team_b_name' => 'Biru',
            'team_a_players' => ['Anthony Ginting'],
            'team_b_players' => ['Viktor Axelsen'],
            'first_server_side' => 'A',
        ]);

        $match = BadmintonMatch::firstOrFail();
        $this->assertNull($match->teamA()->name);
        $this->assertNull($match->teamB()->name);
        $response->assertRedirect(route('scoreboard.show', $match));

        $this->get(route('scoreboard.show', $match))
            ->assertOk()
            ->assertSee('Anthony Ginting')
            ->assertSee('Viktor Axelsen');
    }

    public function test_validation_rejects_missing_second_player_in_doubles(): void
    {
        $response = $this->post('/matches', [
            'system' => 'rally_point',
            'match_type' => 'double',
            'team_a_players' => ['Kevin'],
            'team_b_players' => ['Ahsan', 'Hendra'],
        ]);

        $response->assertSessionHasErrors('team_a_players');
    }

    public function test_end_to_end_rally_point_best_of_three_and_undo_and_reset(): void
    {
        $this->post('/matches', [
            'system' => 'rally_point',
            'match_type' => 'double',
            'team_a_players' => ['Kevin', 'Marcus'],
            'team_b_players' => ['Ahsan', 'Hendra'],
            'first_server_side' => 'A',
        ]);

        $match = BadmintonMatch::firstOrFail();

        // Score 20-20 (deuce)
        for ($i = 0; $i < 20; $i++) {
            $this->postJson(route('rallies.store', $match), ['winner_side' => 'A'])->assertOk();
            $this->postJson(route('rallies.store', $match), ['winner_side' => 'B'])->assertOk();
        }

        // A wins 2 points -> 22-20 wins Game 1
        $this->postJson(route('rallies.store', $match), ['winner_side' => 'A'])->assertOk()
            ->assertJsonPath('active_game.is_finished', false);

        $this->postJson(route('rallies.store', $match), ['winner_side' => 'A'])->assertOk()
            ->assertJsonPath('active_game.score_a', 22)
            ->assertJsonPath('active_game.score_b', 20)
            ->assertJsonPath('active_game.is_finished', true)
            ->assertJsonPath('active_game.winner_side', 'A');

        // Cannot score more rallies once game is finished
        $this->postJson(route('rallies.store', $match), ['winner_side' => 'A'])
            ->assertStatus(422);

        // Undo winning rally of Game 1
        $this->postJson(route('rallies.undo', $match))->assertOk()
            ->assertJsonPath('active_game.score_a', 21)
            ->assertJsonPath('active_game.is_finished', false);

        // Re-win Game 1
        $this->postJson(route('rallies.store', $match), ['winner_side' => 'A'])->assertOk()
            ->assertJsonPath('active_game.is_finished', true);

        // Start Game 2
        $this->postJson(route('scoreboard.next-game', $match))->assertOk()
            ->assertJsonPath('match.current_game', 2)
            ->assertJsonPath('active_game.score_a', 0);

        // B wins Game 2 (21-0)
        for ($i = 0; $i < 21; $i++) {
            $this->postJson(route('rallies.store', $match), ['winner_side' => 'B'])->assertOk();
        }

        // Start Game 3
        $this->postJson(route('scoreboard.next-game', $match))->assertOk()
            ->assertJsonPath('match.current_game', 3);

        // Reach 11 in Game 3 -> should_prompt_side_swap = true
        for ($i = 0; $i < 11; $i++) {
            $res = $this->postJson(route('rallies.store', $match), ['winner_side' => 'A'])->assertOk();
        }
        $res->assertJsonPath('indicators.should_prompt_side_swap', true);

        // Acknowledge side swap
        $this->postJson(route('scoreboard.swap-sides', $match))->assertOk()
            ->assertJsonPath('indicators.should_prompt_side_swap', false)
            ->assertJsonPath('indicators.court_sides_swapped', true);

        // Finish Game 3 (21-0) -> Match finished, winner A
        for ($i = 0; $i < 10; $i++) {
            $res = $this->postJson(route('rallies.store', $match), ['winner_side' => 'A'])->assertOk();
        }
        $res->assertJsonPath('match.status', 'finished')
            ->assertJsonPath('match.winner_side', 'A');

        // Reset match -> back to Game 1 (0-0)
        $this->postJson(route('scoreboard.reset', $match))->assertOk()
            ->assertJsonPath('match.status', 'ongoing')
            ->assertJsonPath('match.current_game', 1)
            ->assertJsonPath('active_game.score_a', 0)
            ->assertJsonPath('active_game.score_b', 0);
    }

    public function test_classic_mode_endpoint_behavior(): void
    {
        $this->post('/matches', [
            'system' => 'classic',
            'match_type' => 'single',
            'team_a_players' => ['Taufik'],
            'team_b_players' => ['Lee Chong Wei'],
            'first_server_side' => 'A',
        ]);

        $match = BadmintonMatch::firstOrFail();

        // Receiver B wins -> 0-0, server becomes B
        $this->postJson(route('rallies.store', $match), ['winner_side' => 'B'])->assertOk()
            ->assertJsonPath('active_game.score_a', 0)
            ->assertJsonPath('active_game.score_b', 0)
            ->assertJsonPath('server.team_side', 'B');

        // Server B wins -> 0-1, server remains B
        $this->postJson(route('rallies.store', $match), ['winner_side' => 'B'])->assertOk()
            ->assertJsonPath('active_game.score_a', 0)
            ->assertJsonPath('active_game.score_b', 1)
            ->assertJsonPath('server.team_side', 'B');
    }
}
