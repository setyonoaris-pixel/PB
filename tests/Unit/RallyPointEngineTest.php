<?php

namespace Tests\Unit;

use App\Services\Scoring\RallyPointEngine;
use PHPUnit\Framework\TestCase;

class RallyPointEngineTest extends TestCase
{
    private RallyPointEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new RallyPointEngine;
    }

    public function test_points_are_awarded_regardless_of_who_served(): void
    {
        $serverWins = $this->engine->applyRally(5, 3, 'A', 'A');
        $this->assertSame(6, $serverWins['score_a']);
        $this->assertSame(3, $serverWins['score_b']);
        $this->assertTrue($serverWins['server_retained']);
        $this->assertSame('A', $serverWins['next_server_side']);

        $receiverWins = $this->engine->applyRally(6, 3, 'A', 'B');
        $this->assertSame(6, $receiverWins['score_a']);
        $this->assertSame(4, $receiverWins['score_b']);
        $this->assertFalse($receiverWins['server_retained']);
        $this->assertSame('B', $receiverWins['next_server_side']);
    }

    public function test_standard_win_at_21_points(): void
    {
        $result = $this->engine->applyRally(20, 18, 'A', 'A');

        $this->assertSame(21, $result['score_a']);
        $this->assertTrue($result['is_finished']);
        $this->assertSame('A', $result['winner_side']);
    }

    public function test_deuce_requires_two_point_lead(): void
    {
        // 20-20 -> A wins -> 21-20 (not finished yet)
        $first = $this->engine->applyRally(20, 20, 'A', 'A');
        $this->assertSame(21, $first['score_a']);
        $this->assertSame(20, $first['score_b']);
        $this->assertFalse($first['is_finished']);
        $this->assertNull($first['winner_side']);

        // 21-20 -> A wins -> 22-20 (finished!)
        $second = $this->engine->applyRally(21, 20, 'A', 'A');
        $this->assertSame(22, $second['score_a']);
        $this->assertSame(20, $second['score_b']);
        $this->assertTrue($second['is_finished']);
        $this->assertSame('A', $second['winner_side']);
    }

    public function test_cap_at_30_points(): void
    {
        $result = $this->engine->applyRally(29, 29, 'B', 'A');

        $this->assertSame(30, $result['score_a']);
        $this->assertSame(29, $result['score_b']);
        $this->assertTrue($result['is_finished']);
        $this->assertSame('A', $result['winner_side']);
    }

    public function test_game_point_detection(): void
    {
        $this->assertSame('A', $this->engine->gamePointSide(20, 18, 'A'));
        $this->assertNull($this->engine->gamePointSide(20, 20, 'A'));
        $this->assertSame('A', $this->engine->gamePointSide(21, 20, 'B'));
        $this->assertNull($this->engine->gamePointSide(29, 29, 'A')); // both can win next rally
    }
}
