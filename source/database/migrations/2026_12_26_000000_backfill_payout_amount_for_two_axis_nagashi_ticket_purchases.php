<?php

use App\Models\TicketPurchase;
use App\UseCases\TicketPurchase\CalculatePayoutAmountAction;
use Illuminate\Database\Migrations\Migration;

/**
 * 2頭軸流し（axis1/axis2 形式）は組み合わせに展開されず、的中しても払戻金額が記録されていなかった。
 * 払戻金額が未記録の対象馬券について、登録済みのレース結果から払戻金額を計算して補完する。
 */
return new class extends Migration
{
    public function up(): void
    {
        $calculatePayoutAmount = app(CalculatePayoutAmountAction::class);

        TicketPurchase::query()
            ->whereNull('payout_amount')
            ->whereNotNull('race_id')
            ->whereNotNull('selections->axis1')
            ->eachById(function (TicketPurchase $purchase) use ($calculatePayoutAmount): void {
                $payoutAmount = $calculatePayoutAmount->execute($purchase);
                if ($payoutAmount !== null) {
                    $purchase->update(['payout_amount' => $payoutAmount]);
                }
            });
    }

    public function down(): void
    {
        // 補完した金額は正しい値のため戻さない
    }
};
