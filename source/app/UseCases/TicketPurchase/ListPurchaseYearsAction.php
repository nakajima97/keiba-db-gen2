<?php

namespace App\UseCases\TicketPurchase;

use Illuminate\Support\Facades\DB;

/**
 * ユーザーの馬券があるレースの開催年を新しい順に返す。分析画面の期間フィルタの選択肢に使う。
 */
class ListPurchaseYearsAction
{
    /**
     * @return list<string>
     */
    public function execute(int $userId): array
    {
        return DB::table('ticket_purchases')
            ->join('races', 'ticket_purchases.race_id', '=', 'races.id')
            ->where('ticket_purchases.user_id', $userId)
            ->distinct()
            ->pluck('races.race_date')
            ->map(fn (string $raceDate): string => substr($raceDate, 0, 4))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }
}
