<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMatchRequest;
use App\Models\BadmintonMatch;
use App\Services\MatchService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatchSetupController extends Controller
{
    public function __construct(private readonly MatchService $matchService) {}

    public function index(Request $request): View
    {
        $system = in_array($request->query('system'), ['rally_point', 'classic'], true)
            ? $request->query('system')
            : 'rally_point';

        $matchType = in_array($request->query('match_type'), ['single', 'double'], true)
            ? $request->query('match_type')
            : 'single';

        return view('matches.setup', [
            'system' => $system,
            'matchType' => $matchType,
            'recentMatches' => $this->recentMatches(),
        ]);
    }

    public function players(Request $request): View
    {
        $system = in_array($request->query('system'), ['rally_point', 'classic'], true)
            ? $request->query('system')
            : 'rally_point';

        $matchType = in_array($request->query('match_type'), ['single', 'double'], true)
            ? $request->query('match_type')
            : 'single';

        return view('matches.setup-players', [
            'system' => $system,
            'matchType' => $matchType,
            'recentMatches' => $this->recentMatches(),
        ]);
    }

    public function store(StoreMatchRequest $request): RedirectResponse
    {
        $match = $this->matchService->createMatch($request->validated());

        return redirect()->route('scoreboard.show', $match);
    }

    /**
     * @return Collection<int, BadmintonMatch>
     */
    private function recentMatches(): Collection
    {
        return BadmintonMatch::with(['teams.players', 'games', 'winnerTeam.players'])
            ->latest()
            ->take(10)
            ->get();
    }
}
