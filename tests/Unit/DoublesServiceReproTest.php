<?php

namespace Tests\Unit;

use App\Services\MatchService;
use App\Services\Scoring\ClassicEngine;
use App\Services\Scoring\RallyPointEngine;
use App\Services\ServerResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoublesServiceReproTest extends TestCase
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

    /** @group repro */
    public function test_rally_point_doubles_player2_serves_after_player1_side_out(): void
    {
        $match = $this->matchService->createMatch([
            'system' => 'rally_point',
            'match_type' => 'double',
            'team_a_players' => ['Kevin', 'Marcus'],
            'team_b_players' => ['Ahsan', 'Hendra'],
            'first_server_side' => 'A',
        ]);

        // 0-0: Kevin (P1, Right) serves.
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('Kevin', $state['server']['player_name']);

        // Rally 1: Team B wins -> "Kevin mati", servis pindah ke Tim B.
        $match = $this->matchService->recordRally($match, 'B');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('B', $state['server']['team_side']);

        // Rally 2: Team A wins (while B serving) -> servis kembali ke Tim A.
        // Harusnya Marcus (P2) melayani karena skor A menjadi 1 (ganjil -> Kiri).
        $match = $this->matchService->recordRally($match, 'A');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('A', $state['server']['team_side']);
        $this->assertSame('Marcus', $state['server']['player_name'], 'Pemain 2 harusnya melayani setelah servis kembali ke Tim A');
    }

    /** @group repro */
    public function test_classic_doubles_player2_serves_after_player1_side_out(): void
    {
        $match = $this->matchService->createMatch([
            'system' => 'classic',
            'match_type' => 'double',
            'team_a_players' => ['Kevin', 'Marcus'],
            'team_b_players' => ['Ahsan', 'Hendra'],
            'first_server_side' => 'A',
        ]);

        // 0-0: Kevin (P1, Right) serves.
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('Kevin', $state['server']['player_name']);

        // Rally 1: Team B wins (receiver) -> Classic: tidak ada poin, skor tetap 0-0.
        // Servis pertama di awal game hanya 1 kesempatan, jadi servis langsung pindah ke Tim B.
        $match = $this->matchService->recordRally($match, 'B');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('B', $state['server']['team_side']);
        $this->assertSame('Ahsan', $state['server']['player_name']);

        // Rally 2: Team A wins (receiver) -> Tim B kalah dengan 2 kesempatan servis,
        // sehingga pasangan Ahsan (Hendra) yang lanjut melayani, bukan kembali ke Tim A.
        $match = $this->matchService->recordRally($match, 'A');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('B', $state['server']['team_side'], 'Kesempatan servis ke-2 masih milik Tim B');
        $this->assertSame('Hendra', $state['server']['player_name'], 'Pasangan yang melayani pada kesempatan ke-2');

        // Rally 3: Team A wins lagi -> kesempatan servis Tim B habis, servis pindah ke Tim A.
        // Skor A masih 0 (genap -> Kanan), sehingga pemain Kanan Tim A yang melayani.
        $match = $this->matchService->recordRally($match, 'A');
        $state = $this->matchService->buildScoreboardState($match);
        $this->assertSame('A', $state['server']['team_side'], 'Servis kembali ke Tim A setelah kedua kesempatan Tim B habis');
        $this->assertSame('Kevin', $state['server']['player_name'], 'Pemain Kanan Tim A melayani karena skor A genap');
    }
}
