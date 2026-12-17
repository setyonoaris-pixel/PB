<?php

namespace Database\Seeders;

use App\Services\MatchService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var MatchService $matchService */
        $matchService = app(MatchService::class);

        $doubles = $matchService->createMatch([
            'system' => 'rally_point',
            'match_type' => 'double',
            'team_a_name' => 'Minions',
            'team_b_name' => 'Daddies',
            'team_a_players' => ['Kevin', 'Marcus'],
            'team_b_players' => ['Ahsan', 'Hendra'],
            'first_server_side' => 'A',
        ]);

        $matchService->recordRally($doubles, 'A');
        $matchService->recordRally($doubles, 'B');

        $matchService->createMatch([
            'system' => 'classic',
            'match_type' => 'single',
            'team_a_players' => ['Taufik Hidayat'],
            'team_b_players' => ['Lin Dan'],
            'first_server_side' => 'A',
        ]);
    }
}
