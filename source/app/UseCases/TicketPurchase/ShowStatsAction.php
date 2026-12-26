<?php

namespace App\UseCases\TicketPurchase;

use App\Enums\TicketTypeName;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 馬券種別成績画面に表示する、券種 × 買い方ごとの金額・回収率・的中率を集計して返す。
 *
 * 集計対象は払戻情報（race_payouts）が入力済みのレースの馬券のみ。
 * 当落は payout_amount の有無で判定するため、払戻金額を計算できない以下の馬券は除外する:
 * - 単価未入力、または有効な組み合わせが成立しない馬券
 * - 単複（{@see CalculatePayoutAmountAction} が払戻計算に対応していない）
 */
class ShowStatsAction
{
    public function __construct(
        private readonly ExpandSelectionsAction $expandSelections,
    ) {}

    /**
     * @param  string  $period  1m/3m/6m/1y/all、または西暦4桁の年
     * @return array{
     *   summary: array{
     *     count: int,
     *     purchase_amount: int,
     *     payout_amount: int,
     *     return_rate: float,
     *     hit_rate: float,
     *   }|null,
     *   ticketTypes: list<array{
     *     name: string,
     *     label: string,
     *     count: int,
     *     purchase_amount: int,
     *     payout_amount: int,
     *     return_rate: float,
     *     hit_rate: float,
     *     buy_types: list<array{
     *       name: string,
     *       label: string,
     *       count: int,
     *       purchase_amount: int,
     *       payout_amount: int,
     *       return_rate: float,
     *       hit_rate: float,
     *     }>,
     *   }>,
     * }
     */
    public function execute(int $userId, string $period): array
    {
        $startDate = $this->resolveStartDate($period);

        $tickets = DB::table('ticket_purchases')
            ->join('races', 'ticket_purchases.race_id', '=', 'races.id')
            ->join('ticket_types', 'ticket_purchases.ticket_type_id', '=', 'ticket_types.id')
            ->join('buy_types', 'ticket_purchases.buy_type_id', '=', 'buy_types.id')
            ->where('ticket_purchases.user_id', $userId)
            ->where('ticket_types.name', '!=', TicketTypeName::Tanpuku->value)
            ->whereNotNull('ticket_purchases.unit_stake')
            ->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('race_payouts')
                    ->whereColumn('race_payouts.race_id', 'races.id');
            })
            ->when($startDate !== null, fn ($query) => $query->where('races.race_date', '>=', $startDate))
            ->when(ctype_digit($period), fn ($query) => $query->whereYear('races.race_date', $period))
            ->orderBy('ticket_types.sort_order')
            ->orderBy('buy_types.sort_order')
            ->select([
                'ticket_purchases.selections',
                'ticket_purchases.unit_stake',
                'ticket_purchases.payout_amount',
                'ticket_types.name as ticket_type_name',
                'ticket_types.label as ticket_type_label',
                'buy_types.name as buy_type_name',
                'buy_types.label as buy_type_label',
            ])
            ->get()
            ->map(function (object $row): array {
                $selections = json_decode((string) $row->selections, true);
                $combinations = $this->expandSelections->execute(
                    $row->ticket_type_name,
                    $row->buy_type_name,
                    is_array($selections) ? $selections : null,
                );

                return [
                    'ticket_type_name' => $row->ticket_type_name,
                    'ticket_type_label' => $row->ticket_type_label,
                    'buy_type_name' => $row->buy_type_name,
                    'buy_type_label' => $row->buy_type_label,
                    'purchase_amount' => (int) $row->unit_stake * count($combinations),
                    'payout_amount' => (int) $row->payout_amount,
                ];
            })
            ->filter(fn (array $ticket): bool => $ticket['purchase_amount'] > 0);

        if ($tickets->isEmpty()) {
            return ['summary' => null, 'ticketTypes' => []];
        }

        $ticketTypes = $tickets
            ->groupBy('ticket_type_name')
            ->map(fn (Collection $ticketTypeTickets, string $ticketTypeName): array => [
                'name' => $ticketTypeName,
                'label' => $ticketTypeTickets->first()['ticket_type_label'],
                ...$this->aggregate($ticketTypeTickets),
                'buy_types' => $ticketTypeTickets
                    ->groupBy('buy_type_name')
                    ->map(fn (Collection $buyTypeTickets, string $buyTypeName): array => [
                        'name' => $buyTypeName,
                        'label' => $buyTypeTickets->first()['buy_type_label'],
                        ...$this->aggregate($buyTypeTickets),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        return [
            'summary' => $this->aggregate($tickets),
            'ticketTypes' => $ticketTypes,
        ];
    }

    /**
     * @param  Collection<int, array{purchase_amount: int, payout_amount: int}>  $tickets  1件以上、かつ購入額が正の馬券のみ
     * @return array{count: int, purchase_amount: int, payout_amount: int, return_rate: float, hit_rate: float}
     */
    private function aggregate(Collection $tickets): array
    {
        $count = $tickets->count();
        $purchaseAmount = (int) $tickets->sum('purchase_amount');
        $payoutAmount = (int) $tickets->sum('payout_amount');
        $hitCount = $tickets->where('payout_amount', '>', 0)->count();

        return [
            'count' => $count,
            'purchase_amount' => $purchaseAmount,
            'payout_amount' => $payoutAmount,
            'return_rate' => round($payoutAmount / $purchaseAmount * 100, 1),
            'hit_rate' => round($hitCount / $count * 100, 1),
        ];
    }

    private function resolveStartDate(string $period): ?string
    {
        return match ($period) {
            '1m' => now()->subMonthNoOverflow()->toDateString(),
            '3m' => now()->subMonthsNoOverflow(3)->toDateString(),
            '6m' => now()->subMonthsNoOverflow(6)->toDateString(),
            '1y' => now()->subYearNoOverflow()->toDateString(),
            default => null,
        };
    }
}
