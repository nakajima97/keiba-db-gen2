<?php

use App\Models\BuyType;
use App\Models\Race;
use App\Models\RacePayout;
use App\Models\RacePayoutHorse;
use App\Models\TicketPurchase;
use App\Models\TicketType;
use App\Models\User;
use Database\Seeders\BuyTypeSeeder;
use Database\Seeders\TicketTypeSeeder;

beforeEach(function () {
    $this->seed(TicketTypeSeeder::class);
    $this->seed(BuyTypeSeeder::class);
});

/**
 * 馬券種別成績テスト用の馬券購入データを作成するヘルパー。
 *
 * @param  array<string, mixed>  $selections
 */
function createStatsTicket(
    User $user,
    string $ticketType,
    string $buyType,
    array $selections,
    ?int $unitStake = 100,
    ?int $payoutAmount = null,
    ?string $raceDate = null,
    bool $hasResult = true,
): void {
    $race = Race::factory()->create(['race_date' => $raceDate ?? now()->toDateString()]);
    $ticketTypeId = TicketType::where('name', $ticketType)->value('id');

    if ($hasResult) {
        RacePayout::factory()->create(['race_id' => $race->id, 'ticket_type_id' => $ticketTypeId]);
    }

    TicketPurchase::factory()->create([
        'user_id' => $user->id,
        'race_id' => $race->id,
        'ticket_type_id' => $ticketTypeId,
        'buy_type_id' => BuyType::where('name', $buyType)->value('id'),
        'selections' => $selections,
        'unit_stake' => $unitStake,
        'payout_amount' => $payoutAmount,
    ]);
}

test('ゲストはログイン画面にリダイレクトされる', function () {
    // Act
    $response = $this->get(route('tickets.stats'));

    // Assert
    $response->assertRedirect(route('login'));
});

test('券種ごとの小計・買い方ごとの内訳・全体の合計がマスタの並び順で返る', function () {
    // Arrange
    $user = User::factory()->create();
    createStatsTicket($user, 'sanrenpuku', 'box', ['horses' => [1, 2, 3]]);
    createStatsTicket($user, 'umaren', 'box', ['horses' => [1, 2, 3]], payoutAmount: 150);
    createStatsTicket($user, 'umaren', 'nagashi', ['axis' => [1], 'others' => [2, 3, 4, 5]], payoutAmount: 1000);
    createStatsTicket($user, 'umaren', 'nagashi', ['axis' => [1], 'others' => [2]]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.stats'));

    // Assert
    $response->assertInertia(fn ($page) => $page
        ->component('tickets/stats')
        ->where('period', 'all')
        ->where('summary', ['count' => 4, 'purchase_amount' => 900, 'payout_amount' => 1150, 'return_rate' => 127.8, 'hit_rate' => 50])
        ->where('ticketTypes', [
            [
                'name' => 'umaren', 'label' => '馬連',
                'count' => 3, 'purchase_amount' => 800, 'payout_amount' => 1150, 'return_rate' => 143.8, 'hit_rate' => 66.7,
                'buy_types' => [
                    ['name' => 'nagashi', 'label' => '流し', 'count' => 2, 'purchase_amount' => 500, 'payout_amount' => 1000, 'return_rate' => 200, 'hit_rate' => 50],
                    ['name' => 'box', 'label' => 'ボックス', 'count' => 1, 'purchase_amount' => 300, 'payout_amount' => 150, 'return_rate' => 50, 'hit_rate' => 100],
                ],
            ],
            [
                'name' => 'sanrenpuku', 'label' => '三連複',
                'count' => 1, 'purchase_amount' => 100, 'payout_amount' => 0, 'return_rate' => 0, 'hit_rate' => 0,
                'buy_types' => [
                    ['name' => 'box', 'label' => 'ボックス', 'count' => 1, 'purchase_amount' => 100, 'payout_amount' => 0, 'return_rate' => 0, 'hit_rate' => 0],
                ],
            ],
        ])
    );
});

test('集計対象外の馬券のみの場合は空の結果が返る', function (Closure $createTicket) {
    // Arrange
    $user = User::factory()->create();
    $createTicket($user);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.stats'));

    // Assert
    $response->assertInertia(fn ($page) => $page
        ->where('summary', null)
        ->where('ticketTypes', [])
    );
})->with([
    '馬券なし' => [fn () => fn (User $user) => null],
    '他ユーザーの馬券' => [fn () => fn (User $user) => createStatsTicket(User::factory()->create(), 'tansho', 'single', ['horses' => [1]])],
    'レース結果が未入力' => [fn () => fn (User $user) => createStatsTicket($user, 'tansho', 'single', ['horses' => [1]], hasResult: false)],
    '単価が未入力' => [fn () => fn (User $user) => createStatsTicket($user, 'tansho', 'single', ['horses' => [1]], unitStake: null)],
    '有効な組み合わせがない' => [fn () => fn (User $user) => createStatsTicket($user, 'umaren', 'box', ['horses' => [1]])],
    '単複' => [fn () => fn (User $user) => createStatsTicket($user, 'tanpuku', 'single', ['horses' => [1]])],
]);

test('期間を指定するとレース開催日で絞り込まれる', function (string $period, string $expectedPeriod, int $expectedCount) {
    // Arrange
    $this->travelTo('2026-06-15');
    $user = User::factory()->create();
    foreach (['2026-05-15', '2026-05-14', '2026-03-14', '2025-12-14', '2025-06-14'] as $raceDate) {
        createStatsTicket($user, 'tansho', 'single', ['horses' => [1]], raceDate: $raceDate);
    }

    // Act
    $response = $this->actingAs($user)->get(route('tickets.stats', ['period' => $period]));

    // Assert
    $response->assertInertia(fn ($page) => $page
        ->where('period', $expectedPeriod)
        ->where('summary.count', $expectedCount)
    );
})->with([
    ['1m', '1m', 1],
    ['3m', '3m', 2],
    ['6m', '6m', 3],
    ['1y', '1y', 4],
    ['all', 'all', 5],
    ['invalid', 'all', 5],
]);

test('年を指定するとその年の1月1日から12月31日のレースだけが集計される', function () {
    // Arrange
    $user = User::factory()->create();
    foreach (['2024-12-31', '2025-01-01', '2025-12-31', '2026-01-01'] as $raceDate) {
        createStatsTicket($user, 'tansho', 'single', ['horses' => [1]], raceDate: $raceDate);
    }

    // Act
    $response = $this->actingAs($user)->get(route('tickets.stats', ['period' => '2025']));

    // Assert
    $response->assertInertia(fn ($page) => $page
        ->where('period', '2025')
        ->where('years', ['2026', '2025', '2024'])
        ->where('summary.count', 2)
    );
});

test('自分の馬券がない年は選択肢に含まれず、指定しても全期間として扱われる', function () {
    // Arrange
    $user = User::factory()->create();
    createStatsTicket($user, 'tansho', 'single', ['horses' => [1]], raceDate: '2025-06-01');
    createStatsTicket(User::factory()->create(), 'tansho', 'single', ['horses' => [1]], raceDate: '2024-06-01');

    // Act
    $response = $this->actingAs($user)->get(route('tickets.stats', ['period' => '2024']));

    // Assert
    $response->assertInertia(fn ($page) => $page
        ->where('period', 'all')
        ->where('years', ['2025'])
        ->where('summary.count', 1)
    );
});

test('月末でも期間の開始日が翌月に繰り越されない', function () {
    // Arrange
    $this->travelTo('2026-03-31');
    $user = User::factory()->create();
    createStatsTicket($user, 'tansho', 'single', ['horses' => [1]], raceDate: '2026-02-28');

    // Act
    $response = $this->actingAs($user)->get(route('tickets.stats', ['period' => '1m']));

    // Assert
    $response->assertInertia(fn ($page) => $page->where('summary.count', 1));
});

test('三連複の2頭軸流しは相手の頭数分の点数で集計される', function () {
    // Arrange
    $user = User::factory()->create();
    createStatsTicket($user, 'sanrenpuku', 'nagashi', ['axis1' => [1], 'axis2' => [2], 'others' => [3, 4, 5]], payoutAmount: 600);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.stats'));

    // Assert
    $response->assertInertia(fn ($page) => $page
        ->where('summary', ['count' => 1, 'purchase_amount' => 300, 'payout_amount' => 600, 'return_rate' => 200, 'hit_rate' => 100])
    );
});

test('払戻金額が未記録の2頭軸流しは、マイグレーションで的中した馬券だけ補完される', function () {
    // Arrange
    $user = User::factory()->create();
    createStatsTicket($user, 'sanrenpuku', 'nagashi', ['axis1' => [1], 'axis2' => [2], 'others' => [3, 4]]);
    createStatsTicket($user, 'sanrenpuku', 'nagashi', ['axis1' => [1], 'axis2' => [5], 'others' => [3, 4]]);
    foreach (RacePayout::all() as $payout) {
        $payout->update(['payout_amount' => 1200]);
        foreach ([1, 2, 3] as $index => $horseNumber) {
            RacePayoutHorse::create(['race_payout_id' => $payout->id, 'horse_number' => $horseNumber, 'sort_order' => $index + 1]);
        }
    }

    // Act
    $migration = require database_path('migrations/2026_12_26_000000_backfill_payout_amount_for_two_axis_nagashi_ticket_purchases.php');
    $migration->up();

    // Assert
    expect(TicketPurchase::orderBy('id')->pluck('payout_amount')->all())->toBe([1200, null]);
});
