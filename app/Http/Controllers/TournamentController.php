<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTournamentRequest;
use App\Models\Tournament;
use App\Models\TournamentFixture;
use App\Services\TournamentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TournamentController extends Controller
{
    public function __construct(private readonly TournamentService $tournamentService) {}

    public function index(Request $request): View
    {
        $activeFormat = in_array($request->query('format'), ['competition', 'knockout'], true)
            ? $request->query('format')
            : 'competition';

        $tournaments = Tournament::with(['participants', 'winnerParticipant'])
            ->withCount('fixtures')
            ->when($request->filled('format'), fn ($q) => $q->where('format', $activeFormat))
            ->latest()
            ->take(15)
            ->get();

        return view('tournaments.index', [
            'activeFormat' => $activeFormat,
            'tournaments' => $tournaments,
        ]);
    }

    public function store(StoreTournamentRequest $request): RedirectResponse
    {
        $tournament = $this->tournamentService->createTournament($request->validated());

        return redirect()->route('tournaments.show', $tournament);
    }

    public function show(Tournament $tournament): View
    {
        $tournament->load([
            'participants',
            'winnerParticipant',
            'fixtures.participantA',
            'fixtures.participantB',
            'fixtures.winnerParticipant',
            'fixtures.badmintonMatch.games',
            'fixtures.badmintonMatch.teams',
        ]);

        $standings = $tournament->isCompetition()
            ? $this->tournamentService->computeCompetitionStandings($tournament)
            : [];

        $fixturesByRound = $tournament->fixtures->groupBy('round');
        $totalRounds = $fixturesByRound->keys()->max() ?? 1;

        $roundLabels = [];
        foreach ($fixturesByRound->keys() as $round) {
            $roundLabels[$round] = $tournament->isKnockout()
                ? $this->tournamentService->knockoutRoundLabel((int) $round, (int) $totalRounds)
                : 'Pekan / Putaran '.$round;
        }

        return view('tournaments.show', [
            'tournament' => $tournament,
            'standings' => $standings,
            'fixturesByRound' => $fixturesByRound,
            'roundLabels' => $roundLabels,
        ]);
    }

    public function startFixture(Tournament $tournament, TournamentFixture $fixture): RedirectResponse
    {
        if ($fixture->tournament_id !== $tournament->id) {
            abort(404);
        }

        try {
            $match = $this->tournamentService->startOrGetFixtureMatch($fixture);

            return redirect()->route('scoreboard.show', $match);
        } catch (DomainException $e) {
            return back()->withErrors(['fixture' => $e->getMessage()]);
        }
    }
}
