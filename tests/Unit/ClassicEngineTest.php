<?php

namespace Tests\Unit;

use App\Services\Scoring\ClassicEngine;
use PHPUnit\Framework\TestCase;

class ClassicEngineTest extends TestCase
{
    private ClassicEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new ClassicEngine;
    }

    public function test_only_server_can_score_point(): void
    {
        // Server wins rally -> +1
        $serverWins = $this->engine->applyRally(4, 2, 'A', 'A');
        $this->assertSame(5, $serverWins['score_a']);
        $this->assertSame(2, $serverWins['score_b']);
        $this->assertTrue($serverWins['point_awarded']);
        $this->assertTrue($serverWins['server_retained']);
        $this->assertSame('A', $serverWins['next_server_side']);

        // Receiver wins rally -> 0 points, service side-out
        $receiverWins = $this->engine->applyRally(5, 2, 'A', 'B');
        $this->assertSame(5, $receiverWins['score_a']);
        $this->assertSame(2, $receiverWins['score_b']);
        $this->assertFalse($receiverWins['point_awarded']);
        $this->assertFalse($receiverWins['server_retained']);
        $this->assertSame('B', $receiverWins['next_server_side']);
    }

    public function test_classic_game_wins_at_15_points(): void
    {
        $result = $this->engine->applyRally(14, 13, 'A', 'A');

        $this->assertSame(15, $result['score_a']);
        $this->assertTrue($result['is_finished']);
        $this->assertSame('A', $result['winner_side']);
    }

    public function test_classic_game_point_only_when_server_at_14(): void
    {
        $this->assertSame('A', $this->engine->gamePointSide(14, 14, 'A'));
        $this->assertSame('B', $this->engine->gamePointSide(14, 14, 'B'));
        $this->assertNull($this->engine->gamePointSide(14, 10, 'B'));
    }
}
