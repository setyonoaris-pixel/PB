<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRallyRequest;
use App\Models\BadmintonMatch;
use App\Services\MatchService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RallyController extends Controller
{
    public function __construct(private readonly MatchService $matchService) {}

    public function store(StoreRallyRequest $request, BadmintonMatch $match): JsonResponse|RedirectResponse
    {
        try {
            $updatedMatch = $this->matchService->recordRally($match, $request->validated('winner_side'));
            $state = $this->matchService->buildScoreboardState($updatedMatch);

            if ($request->wantsJson()) {
                return response()->json($state);
            }

            return redirect()->route('scoreboard.show', $updatedMatch);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['rally' => $e->getMessage()]);
        }
    }

    public function undo(Request $request, BadmintonMatch $match): JsonResponse|RedirectResponse
    {
        try {
            $updatedMatch = $this->matchService->undoLastRally($match);
            $state = $this->matchService->buildScoreboardState($updatedMatch);

            if ($request->wantsJson()) {
                return response()->json($state);
            }

            return redirect()->route('scoreboard.show', $updatedMatch);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['rally' => $e->getMessage()]);
        }
    }
}
