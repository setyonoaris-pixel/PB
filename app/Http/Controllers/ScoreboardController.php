<?php

namespace App\Http\Controllers;

use App\Models\BadmintonMatch;
use App\Services\MatchService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreboardController extends Controller
{
    public function __construct(private readonly MatchService $matchService) {}

    public function show(Request $request, BadmintonMatch $match): View|JsonResponse
    {
        $state = $this->matchService->buildScoreboardState($match);

        if ($request->wantsJson()) {
            return response()->json($state);
        }

        return view('scoreboard.show', [
            'match' => $match,
            'initialState' => $state,
        ]);
    }

    public function nextGame(Request $request, BadmintonMatch $match): JsonResponse|RedirectResponse
    {
        try {
            $updatedMatch = $this->matchService->startNextGame($match);
            $state = $this->matchService->buildScoreboardState($updatedMatch);

            if ($request->wantsJson()) {
                return response()->json($state);
            }

            return redirect()->route('scoreboard.show', $updatedMatch);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['match' => $e->getMessage()]);
        }
    }

    public function reset(Request $request, BadmintonMatch $match): JsonResponse|RedirectResponse
    {
        $updatedMatch = $this->matchService->resetMatch($match);
        $state = $this->matchService->buildScoreboardState($updatedMatch);

        if ($request->wantsJson()) {
            return response()->json($state);
        }

        return redirect()->route('scoreboard.show', $updatedMatch);
    }

    public function swapSides(Request $request, BadmintonMatch $match): JsonResponse|RedirectResponse
    {
        $updatedMatch = $this->matchService->acknowledgeSideSwap($match);
        $state = $this->matchService->buildScoreboardState($updatedMatch);

        if ($request->wantsJson()) {
            return response()->json($state);
        }

        return redirect()->route('scoreboard.show', $updatedMatch);
    }
}
