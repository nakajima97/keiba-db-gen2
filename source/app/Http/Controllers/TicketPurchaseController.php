<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketPurchase\StoreTicketPurchaseRequest;
use App\Models\TicketPurchase;
use App\UseCases\TicketPurchase\DestroyAction;
use App\UseCases\TicketPurchase\IndexAction;
use App\UseCases\TicketPurchase\StoreAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketPurchaseController extends Controller
{
    public function index(Request $request, IndexAction $action): Response
    {
        $onlyMissingResult = $this->isMissingResultFilter($request);
        $result = $action->execute($request->user()->id, $onlyMissingResult);

        return Inertia::render('tickets/index', [
            'purchases' => Inertia::merge(fn () => $result['purchases']),
            'nextCursor' => $result['nextCursor'],
            'onlyMissingResult' => $onlyMissingResult,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tickets/new', [
            'lastVenue' => session('last_venue') ?? '東京',
            'lastRaceDate' => session('last_race_date') ?? now()->toDateString(),
            'lastRaceNumber' => session('last_race_number') ?? 1,
        ]);
    }

    public function store(StoreTicketPurchaseRequest $request, StoreAction $action): RedirectResponse
    {
        $validated = $request->validated();

        $action->execute($validated, $request->user()->id);

        session()->flash('last_venue', $validated['venue']);
        session()->flash('last_race_date', $validated['race_date']);
        session()->flash('last_race_number', $validated['race_number']);

        return redirect()->route('tickets.new');
    }

    public function destroy(TicketPurchase $ticketPurchase, Request $request, DestroyAction $action): RedirectResponse
    {
        $action->execute($ticketPurchase, $request->user());

        return redirect()->route('tickets.index', $this->isMissingResultFilter($request) ? ['result' => 'missing'] : []);
    }

    private function isMissingResultFilter(Request $request): bool
    {
        return $request->query('result') === 'missing';
    }
}
