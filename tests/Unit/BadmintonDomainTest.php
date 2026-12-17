<?php

namespace Tests\Unit;

use App\Services\MatchService;
use App\Services\Scoring\ClassicEngine;
use App\Services\Scoring\RallyPointEngine;
use App\Services\ServerResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BadmintonDomainTest extends TestCase
{
    use RefreshDatabase;

    private MatchService $matchService;

    private ServerResolver $serverResolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->serverResolver = new ServerResolver;
        $this->matchService = new MatchService(
            $this->serverResolver,
            new RallyPointEngine,
            new ClassicEngine,
        );
    }

    public function test_service_side_follows_score_parity(): void
    {
        $this->assertSame('right', $this->serverResolver->resolveServiceSide(0));
        $this->assertSame('left', $this->serverResolver->resolveServiceSide(1));
        $this->assertSame('right', $this->serverResolver->resolveServiceSide(2));
        $this->assertSame('left', $this->serverResolver->resolveServiceSide(19));
    }

    public function test_doubles_rotation_and_side_out_in_rally_point(): void
    {
        $match = $this->matchService->createMatch([
            'system' => 'rally_point',
            'match_type' => 'double',
            'team_a_players' => ['Kevin', 'Marcus'],
            'team_b_players' => ['Ahsan', 'Hendra'],
            'first_server_side' => 'A',
        ]);

        // Initial 0-0: Kevin (pos 1, Right) serves to Ahsan (pos 1, Right)
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('Kevin', $state['server']['player_name']);
        $this->assertSame('right', $state['server']['service_side']);
        $this->assertSame('Ahsan', $state['receiver']['player_name']);

        // Rally 1: Team A wins -> 1-0. Kevin stays server and swaps to Left; Hendra (Left) receives!
        $match = $this->matchService->recordRally($match, 'A');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(1, $state['active_game']['score_a']);
        $this->assertSame(0, $state['active_game']['score_b']);
        $this->assertSame('Kevin', $state['server']['player_name']);
        $this->assertSame('left', $state['server']['service_side']);
        $this->assertSame('Hendra', $state['receiver']['player_name']);

        // Rally 2: Team B wins -> 1-1. Team B does NOT swap (Ahsan=Right, Hendra=Left).
        // Team B score is 1 (odd -> Left), so Hendra serves from Left to Kevin (Left)!
        $match = $this->matchService->recordRally($match, 'B');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(1, $state['active_game']['score_a']);
        $this->assertSame(1, $state['active_game']['score_b']);
        $this->assertSame('Hendra', $state['server']['player_name']);
        $this->assertSame('left', $state['server']['service_side']);
        $this->assertSame('Kevin', $state['receiver']['player_name']);

        // Rally 3: Team B wins -> 1-2. Hendra stays server and swaps to Right; Marcus (Right) receives!
        $match = $this->matchService->recordRally($match, 'B');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(1, $state['active_game']['score_a']);
        $this->assertSame(2, $state['active_game']['score_b']);
        $this->assertSame('Hendra', $state['server']['player_name']);
        $this->assertSame('right', $state['server']['service_side']);
        $this->assertSame('Marcus', $state['receiver']['player_name']);

        // Rally 4: Team A wins -> 2-2. Team A score is 2 (even -> Right), Marcus is on Right!
        $match = $this->matchService->recordRally($match, 'A');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(2, $state['active_game']['score_a']);
        $this->assertSame(2, $state['active_game']['score_b']);
        $this->assertSame('Marcus', $state['server']['player_name']);
        $this->assertSame('right', $state['server']['service_side']);
        $this->assertSame('Hendra', $state['receiver']['player_name']);
    }

    public function test_doubles_side_out_in_classic_system(): void
    {
        $match = $this->matchService->createMatch([
            'system' => 'classic',
            'match_type' => 'double',
            'team_a_players' => ['Kevin', 'Marcus'],
            'team_b_players' => ['Ahsan', 'Hendra'],
            'first_server_side' => 'A',
        ]);

        // Rally 1: A wins -> 1-0, Kevin moves to Left
        $match = $this->matchService->recordRally($match, 'A');
        // Rally 2: B wins (receiver) -> score stays 1-0, B serves from Right (score 0 even) -> Ahsan!
        $match = $this->matchService->recordRally($match, 'B');

        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(1, $state['active_game']['score_a']);
        $this->assertSame(0, $state['active_game']['score_b']);
        $this->assertSame('Ahsan', $state['server']['player_name']);
        $this->assertSame('right', $state['server']['service_side']);
        $this->assertSame('Marcus', $state['receiver']['player_name']);
    }

    public function test_undo_when_game_and_match_finished_rolls_back_cleanly(): void
    {
        $match = $this->matchService->createMatch([
            'system' => 'rally_point',
            'match_type' => 'single',
            'team_a_players' => ['Ginting'],
            'team_b_players' => ['Axelsen'],
        ]);

        // Win Game 1 (21-0)
        for ($i = 0; $i < 21; $i++) {
            $match = $this->matchService->recordRally($match, 'A');
        }
        $this->assertTrue($match->activeGame()->is_finished);

        // Undo winning point of Game 1
        $match = $this->matchService->undoLastRally($match);
        $this->assertFalse($match->activeGame()->is_finished);
        $this->assertSame(20, $match->activeGame()->score_a);
        $this->assertNull($match->activeGame()->winner_team_id);

        // Re-win Game 1, advance to Game 2, win Game 2 (match finished)
        $match = $this->matchService->recordRally($match, 'A');
        $match = $this->matchService->startNextGame($match);
        for ($i = 0; $i < 21; $i++) {
            $match = $this->matchService->recordRally($match, 'A');
        }

        $this->assertSame('finished', $match->status);
        $this->assertNotNull($match->winner_team_id);

        // Undo winning point of Game 2 -> match reopens!
        $match = $this->matchService->undoLastRally($match);
        $this->assertSame('ongoing', $match->status);
        $this->assertNull($match->winner_team_id);
        $this->assertFalse($match->activeGame()->is_finished);
        $this->assertSame(20, $match->activeGame()->score_a);
    }

    public function test_game_3_interval_prompts_side_swap_at_11_rp_and_8_classic(): void
    {
        // Rally Point Game 3 -> prompt at 11
        $rpMatch = $this->matchService->createMatch([
            'system' => 'rally_point',
            'match_type' => 'single',
            'team_a_players' => ['Ginting'],
            'team_b_players' => ['Axelsen'],
        ]);
        for ($i = 0; $i < 21; $i++) {
            $rpMatch = $this->matchService->recordRally($rpMatch, 'A');
        }
        $rpMatch = $this->matchService->startNextGame($rpMatch);
        for ($i = 0; $i < 21; $i++) {
            $rpMatch = $this->matchService->recordRally($rpMatch, 'B');
        }
        $rpMatch = $this->matchService->startNextGame($rpMatch);
        for ($i = 0; $i < 10; $i++) {
            $rpMatch = $this->matchService->recordRally($rpMatch, 'A');
        }
        $this->assertFalse($this->matchService->buildScoreboardState($rpMatch)['indicators']['should_prompt_side_swap']);

        $rpMatch = $this->matchService->recordRally($rpMatch, 'A');
        $this->assertTrue($this->matchService->buildScoreboardState($rpMatch)['indicators']['should_prompt_side_swap']);

        $rpMatch = $this->matchService->acknowledgeSideSwap($rpMatch);
        $this->assertFalse($this->matchService->buildScoreboardState($rpMatch)['indicators']['should_prompt_side_swap']);

        // Classic Game 3 -> prompt at 8
        $classicMatch = $this->matchService->createMatch([
            'system' => 'classic',
            'match_type' => 'single',
            'team_a_players' => ['Taufik'],
            'team_b_players' => ['Lin Dan'],
        ]);
        for ($i = 0; $i < 15; $i++) {
            $classicMatch = $this->matchService->recordRally($classicMatch, 'A');
        }
        $classicMatch = $this->matchService->startNextGame($classicMatch);
        // Side-out to B, then B scores 15
        $classicMatch = $this->matchService->recordRally($classicMatch, 'B');
        for ($i = 0; $i < 15; $i++) {
            $classicMatch = $this->matchService->recordRally($classicMatch, 'B');
        }
        $classicMatch = $this->matchService->startNextGame($classicMatch);
        // B won game 2, so B serves first in game 3
        for ($i = 0; $i < 8; $i++) {
            $classicMatch = $this->matchService->recordRally($classicMatch, 'B');
        }
        $this->assertTrue($this->matchService->buildScoreboardState($classicMatch)['indicators']['should_prompt_side_swap']);
    }
}
