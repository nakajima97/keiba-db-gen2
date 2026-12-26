<?php

namespace App\Http\Controllers;

use App\UseCases\TicketPurchase\ShowStatsAction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketStatsController extends Controller
{
    public function index(Request $request, ShowStatsAction $action): Response
    {
        $period = $request->query('period');
        $allowed = ['1m', '3m', '6m', '1y', 'all'];
        if (! is_string($period) || ! in_array($period, $allowed, true)) {
            $period = 'all';
        }

        return Inertia::render('tickets/stats', [
            'period' => $period,
            ...$action->execute($request->user()->id, $period),
        ]);
    }
}
