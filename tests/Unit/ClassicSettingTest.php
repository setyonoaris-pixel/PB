<?php

namespace Tests\Unit;

use App\Services\MatchService;
use App\Services\Scoring\ClassicEngine;
use App\Services\Scoring\RallyPointEngine;
use App\Services\ServerResolver;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassicSettingTest extends TestCase
{
    use RefreshDatabase;

    private MatchService $matchService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->matchService = new MatchService(
            new ServerResolver,
            new RallyPointEngine,
            new ClassicEngine,
        );
    }

    private function createClassicSingleMatch()
    {
        return $this->matchService->createMatch([
            'system' => 'classic',
            'match_type' => 'single',
            'team_a_players' => ['Taufik'],
            'team_b_players' => ['Lee Chong Wei'],
            'first_server_side' => 'A',
        ]);
    }

    /**
     * Drive a classic singles match to 13-13 with A serving first.
     */
    private function reach13All($match)
    {
        // A wins 13 rallies in a row -> 13-0 (A keeps serving).
        for ($i = 0; $i < 13; $i++) {
            $match = $this->matchService->recordRally($match, 'A');
        }

        // A loses serve (no point) -> B serves.
        $match = $this->matchService->recordRally($match, 'B');

        // B wins 13 rallies -> 13-13.
        for ($i = 0; $i < 13; $i++) {
            $match = $this->matchService->recordRally($match, 'B');
        }

        return $match;
    }

    public function test_setting_prompt_appears_at_13_all_and_blocks_further_rallies(): void
    {
        $match = $this->reach13All($this->createClassicSingleMatch());

        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(13, $state['active_game']['score_a']);
        $this->assertSame(13, $state['active_game']['score_b']);
        $this->assertTrue($state['indicators']['should_prompt_setting']);
        $this->assertSame(13, $state['indicators']['setting_pending_at']);
        $this->assertSame('A', $state['indicators']['setting_pending_side'], 'Tim A lebih dulu mencapai 13');

        $this->expectException(DomainException::class);
        $this->matchService->recordRally($match, 'B');
    }

    public function test_setting_at_13_all_extends_game_to_18(): void
    {
        $match = $this->reach13All($this->createClassicSingleMatch());

        $match = $this->matchService->decideSetting($match, true);
        $state = $this->matchService->buildScoreboardState($match);

        $this->assertFalse($state['indicators']['should_prompt_setting']);
        $this->assertSame(18, $state['active_game']['setting_target']);

        // B is serving at 13-13; B wins 5 rallies -> 13-18, game over.
        for ($i = 0; $i < 5; $i++) {
            $match = $this->matchService->recordRally($match, 'B');
        }

        $state = $this->matchService->buildScoreboardState($match);
        $this->assertTrue($state['active_game']['is_finished']);
        $this->assertSame('B', $state['active_game']['winner_side']);
        $this->assertSame(18, $state['active_game']['score_b']);
    }

    public function test_declining_setting_at_13_all_keeps_target_15(): void
    {
        $match = $this->reach13All($this->createClassicSingleMatch());

        $match = $this->matchService->decideSetting($match, false);
        $state = $this->matchService->buildScoreboardState($match);

        $this->assertNull($state['active_game']['setting_target']);

        // B serving at 13-13; B wins 2 rallies -> 13-15, game over.
        $match = $this->matchService->recordRally($match, 'B');
        $match = $this->matchService->recordRally($match, 'B');

        $state = $this->matchService->buildScoreboardState($match);
        $this->assertTrue($state['active_game']['is_finished']);
        $this->assertSame('B', $state['active_game']['winner_side']);
        $this->assertSame(15, $state['active_game']['score_b']);
    }

    public function test_setting_accepted_at_13_all_does_not_prompt_again_at_14_all(): void
    {
        $match = $this->reach13All($this->createClassicSingleMatch());
        $match = $this->matchService->decideSetting($match, true);

        // B serving: B wins -> 13-14.
        $match = $this->matchService->recordRally($match, 'B');
        // A wins as receiver -> service to A, no point.
        $match = $this->matchService->recordRally($match, 'A');
        // A wins -> 14-14.
        $match = $this->matchService->recordRally($match, 'A');

        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(14, $state['active_game']['score_a']);
        $this->assertSame(14, $state['active_game']['score_b']);
        $this->assertFalse($state['indicators']['should_prompt_setting'], 'Setting 13 sudah diputuskan, tidak prompt 14 lagi');
        $this->assertSame(18, $state['active_game']['setting_target']);
    }

    public function test_setting_prompt_at_14_all_extends_game_to_17(): void
    {
        $match = $this->reach13All($this->createClassicSingleMatch());
        $match = $this->matchService->decideSetting($match, false);

        // B serving: B wins -> 13-14.
        $match = $this->matchService->recordRally($match, 'B');
        // A wins as receiver -> service to A, no point.
        $match = $this->matchService->recordRally($match, 'A');
        // A wins -> 14-14.
        $match = $this->matchService->recordRally($match, 'A');

        $state = $this->matchService->buildScoreboardState($match);
        $this->assertTrue($state['indicators']['should_prompt_setting']);
        $this->assertSame(14, $state['indicators']['setting_pending_at']);
        $this->assertSame('B', $state['indicators']['setting_pending_side'], 'Tim B lebih dulu mencapai 14');

        $match = $this->matchService->decideSetting($match, true);
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame(17, $state['active_game']['setting_target']);

        // A serving at 14-14; A wins 3 rallies -> 17-14, game over.
        for ($i = 0; $i < 3; $i++) {
            $match = $this->matchService->recordRally($match, 'A');
        }

        $state = $this->matchService->buildScoreboardState($match);
        $this->assertTrue($state['active_game']['is_finished']);
        $this->assertSame('A', $state['active_game']['winner_side']);
        $this->assertSame(17, $state['active_game']['score_a']);
    }
}
