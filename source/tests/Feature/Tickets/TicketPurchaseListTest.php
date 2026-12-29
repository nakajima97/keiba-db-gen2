<?php

use App\Models\Race;
use App\Models\RacePayout;
use App\Models\TicketPurchase;
use App\Models\User;
use App\Support\NanoId;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{venueId: int, ticketTypeId: int, buyTypeId: int, now: CarbonInterface}
 */
function createMasterData(): array
{
    $now = now();

    DB::table('venues')->insert(['name' => '東京', 'created_at' => $now, 'updated_at' => $now]);
    $venueId = DB::table('venues')->where('name', '東京')->value('id');

    $ticketTypeId = DB::table('ticket_types')->insertGetId([
        'name' => 'umaren',
        'label' => '馬連',
        'sort_order' => 4,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $buyTypeId = DB::table('buy_types')->insertGetId([
        'name' => 'nagashi',
        'label' => '流し',
        'sort_order' => 2,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return compact('venueId', 'ticketTypeId', 'buyTypeId', 'now');
}

function createRace(int $venueId, string $date, int $raceNumber, CarbonInterface $now): int
{
    return DB::table('races')->insertGetId([
        'uid' => NanoId::generate(),
        'venue_id' => $venueId,
        'race_date' => $date,
        'race_number' => $raceNumber,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
}

function createTicketPurchase(int $userId, int $raceId, int $ticketTypeId, int $buyTypeId, CarbonInterface $now, int $unitStake = 100): void
{
    DB::table('ticket_purchases')->insert([
        'user_id' => $userId,
        'race_id' => $raceId,
        'ticket_type_id' => $ticketTypeId,
        'buy_type_id' => $buyTypeId,
        'selections' => json_encode(['axis' => [1], 'others' => [2, 3]]),
        'unit_stake' => $unitStake,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
}

test('認証済みユーザーは馬券一覧画面にアクセスできる', function () {
    // Arrange
    $user = User::factory()->create();

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->has('purchases')
        ->has('nextCursor')
    );
});

test('purchases プロパティには認証済みユーザー自身のデータのみ含まれる', function () {
    // Arrange
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    createTicketPurchase($user->id, $raceId, $ticketTypeId, $buyTypeId, $now, 200);
    createTicketPurchase($otherUser->id, $raceId, $ticketTypeId, $buyTypeId, $now, 300);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect(count($purchases))->toBe(1);
            expect($purchases[0]['user_id'] ?? null)->toBeNull();

            return true;
        })
    );
});

test('購入記録がないユーザーでは purchases が空配列で返る', function () {
    // Arrange
    $user = User::factory()->create();

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', [])
    );
});

test('purchases は race_date 降順で並ぶ', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();

    $olderRaceId = createRace($venueId, '2026-04-01', 1, $now);
    $newerRaceId = createRace($venueId, '2026-04-05', 1, $now);

    createTicketPurchase($user->id, $olderRaceId, $ticketTypeId, $buyTypeId, $now);
    createTicketPurchase($user->id, $newerRaceId, $ticketTypeId, $buyTypeId, $now);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['race_date'])->toBe('2026-04-05');
            expect($purchases[1]['race_date'])->toBe('2026-04-01');

            return true;
        })
    );
});

test('同日の purchases は race_number 降順で並ぶ', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();

    $race1Id = createRace($venueId, '2026-04-05', 1, $now);
    $race5Id = createRace($venueId, '2026-04-05', 5, $now);

    createTicketPurchase($user->id, $race1Id, $ticketTypeId, $buyTypeId, $now, 100);
    createTicketPurchase($user->id, $race5Id, $ticketTypeId, $buyTypeId, $now, 200);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['race_number'])->toBe(5);
            expect($purchases[1]['race_number'])->toBe(1);

            return true;
        })
    );
});

test('purchases が30件以下のとき nextCursor は null で返る', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();

    for ($i = 1; $i <= 12; $i++) {
        $raceId = createRace($venueId, '2026-04-05', $i, $now);
        createTicketPurchase($user->id, $raceId, $ticketTypeId, $buyTypeId, $now);
    }

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('nextCursor', null)
    );
});

test('purchases が30件を超えるとき nextCursor は非null で返る', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();

    for ($raceNumber = 1; $raceNumber <= 12; $raceNumber++) {
        createRace($venueId, '2026-04-05', $raceNumber, $now);
    }

    for ($day = 1; $day <= 31; $day++) {
        $date = sprintf('2026-%02d-%02d', intdiv($day, 12) + 3, ($day % 12) + 1);
        $raceNumber = ($day % 12) + 1;

        $raceId = DB::table('races')
            ->where('venue_id', $venueId)
            ->where('race_date', '2026-04-05')
            ->where('race_number', $raceNumber)
            ->value('id');

        if (! $raceId) {
            $raceId = createRace($venueId, $date, $raceNumber, $now);
        }

        createTicketPurchase($user->id, $raceId, $ticketTypeId, $buyTypeId, $now);
    }

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect(count($purchases))->toBe(30);

            return true;
        })
        ->where('nextCursor', fn ($cursor) => $cursor !== null)
    );
});

test('カーソルページネーションは次の30件を返す', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();

    for ($raceNumber = 1; $raceNumber <= 12; $raceNumber++) {
        createRace($venueId, '2026-04-05', $raceNumber, $now);
    }

    for ($day = 1; $day <= 35; $day++) {
        $date = sprintf('2026-%02d-%02d', intdiv($day, 12) + 3, ($day % 12) + 1);
        $raceNumber = ($day % 12) + 1;

        $raceId = DB::table('races')
            ->where('venue_id', $venueId)
            ->where('race_date', '2026-04-05')
            ->where('race_number', $raceNumber)
            ->value('id');

        if (! $raceId) {
            $raceId = createRace($venueId, $date, $raceNumber, $now);
        }

        createTicketPurchase($user->id, $raceId, $ticketTypeId, $buyTypeId, $now);
    }

    $firstResponse = $this->actingAs($user)->get(route('tickets.index'));
    $cursor = $firstResponse->viewData('page')['props']['nextCursor'];

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index', ['cursor' => $cursor]));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect(count($purchases))->toBeGreaterThanOrEqual(1);

            return true;
        })
    );
});

test('未認証ユーザーはログイン画面にリダイレクトされる', function () {
    // Act
    $response = $this->get(route('tickets.index'));

    // Assert
    $response->assertRedirect(route('login'));
});

// ===== payout_amount =====

test('payout_amount が null の馬券: レスポンスの purchases に payout_amount が null で含まれる', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    createTicketPurchase($user->id, $raceId, $ticketTypeId, $buyTypeId, $now);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['payout_amount'])->toBeNull();

            return true;
        })
    );
});

test('payout_amount が設定済みの馬券: レスポンスの purchases に正しい値が含まれる', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    createTicketPurchase($user->id, $raceId, $ticketTypeId, $buyTypeId, $now);

    DB::table('ticket_purchases')
        ->where('user_id', $user->id)
        ->where('race_id', $raceId)
        ->update(['payout_amount' => 5000]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['payout_amount'])->toBe(5000);

            return true;
        })
    );
});

// ===== 合計金額の計算 =====

test('nagashi（流し）・2点: purchase_amount が 単価×2 で返される / num_combinations が 2 で返される', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    DB::table('ticket_purchases')->insert([
        'user_id' => $user->id,
        'race_id' => $raceId,
        'ticket_type_id' => $ticketTypeId,
        'buy_type_id' => $buyTypeId,
        'selections' => json_encode(['axis' => [1], 'others' => [2, 3]]),
        'unit_stake' => 100,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['purchase_amount'])->toBe(200);
            expect($purchases[0]['num_combinations'])->toBe(2);

            return true;
        })
    );
});

test('box（ボックス）・3点: purchase_amount が 単価×3 で返される', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    $boxBuyTypeId = DB::table('buy_types')->insertGetId([
        'name' => 'box',
        'label' => 'ボックス',
        'sort_order' => 3,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('ticket_purchases')->insert([
        'user_id' => $user->id,
        'race_id' => $raceId,
        'ticket_type_id' => $ticketTypeId,
        'buy_type_id' => $boxBuyTypeId,
        'selections' => json_encode(['horses' => [1, 2, 3]]),
        'unit_stake' => 100,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['purchase_amount'])->toBe(300);

            return true;
        })
    );
});

test('formation（フォーメーション）・重複なし: purchase_amount が 単価×全点数 で返される', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    $sanrentanTicketTypeId = DB::table('ticket_types')->insertGetId([
        'name' => 'sanrentan',
        'label' => '三連単',
        'sort_order' => 6,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $formationBuyTypeId = DB::table('buy_types')->insertGetId([
        'name' => 'formation',
        'label' => 'フォーメーション',
        'sort_order' => 4,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('ticket_purchases')->insert([
        'user_id' => $user->id,
        'race_id' => $raceId,
        'ticket_type_id' => $sanrentanTicketTypeId,
        'buy_type_id' => $formationBuyTypeId,
        'selections' => json_encode(['columns' => [[1, 2], [3, 4], [5, 6]]]),
        'unit_stake' => 100,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['purchase_amount'])->toBe(800);

            return true;
        })
    );
});

test('formation（フォーメーション）・重複馬番あり: 有効点数×単価 で返される', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    $sanrentanTicketTypeId = DB::table('ticket_types')->insertGetId([
        'name' => 'sanrentan',
        'label' => '三連単',
        'sort_order' => 6,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $formationBuyTypeId = DB::table('buy_types')->insertGetId([
        'name' => 'formation',
        'label' => 'フォーメーション',
        'sort_order' => 4,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('ticket_purchases')->insert([
        'user_id' => $user->id,
        'race_id' => $raceId,
        'ticket_type_id' => $sanrentanTicketTypeId,
        'buy_type_id' => $formationBuyTypeId,
        'selections' => json_encode(['columns' => [[1, 2], [1, 3], [4, 5]]]),
        'unit_stake' => 600,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['purchase_amount'])->toBe(3600);

            return true;
        })
    );
});

test('unit_stake が null の場合: purchase_amount が null で返される', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    DB::table('ticket_purchases')->insert([
        'user_id' => $user->id,
        'race_id' => $raceId,
        'ticket_type_id' => $ticketTypeId,
        'buy_type_id' => $buyTypeId,
        'selections' => json_encode(['axis' => [1], 'others' => [2, 3]]),
        'unit_stake' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['purchase_amount'])->toBeNull();

            return true;
        })
    );
});

test('同日の purchases は venue_name 降順で並ぶ', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $tokyoVenueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();

    DB::table('venues')->insert(['name' => '中山', 'created_at' => $now, 'updated_at' => $now]);
    $nakayamaVenueId = DB::table('venues')->where('name', '中山')->value('id');

    $tokyoRaceId = createRace($tokyoVenueId, '2026-04-05', 1, $now);
    $nakayamaRaceId = createRace($nakayamaVenueId, '2026-04-05', 1, $now);

    createTicketPurchase($user->id, $tokyoRaceId, $ticketTypeId, $buyTypeId, $now, 100);
    createTicketPurchase($user->id, $nakayamaRaceId, $ticketTypeId, $buyTypeId, $now, 200);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect(count($purchases))->toBe(2);

            $firstVenueName = $purchases[0]['venue_name'];
            $secondVenueName = $purchases[1]['venue_name'];

            expect($firstVenueName >= $secondVenueName)->toBeTrue();

            return true;
        })
    );
});

// ===== num_combinations =====

test('num_combinations: unit_stake が null でも num_combinations が返される', function () {
    // Arrange
    $user = User::factory()->create();

    ['venueId' => $venueId, 'ticketTypeId' => $ticketTypeId, 'buyTypeId' => $buyTypeId, 'now' => $now] = createMasterData();
    $raceId = createRace($venueId, '2026-04-05', 1, $now);

    DB::table('ticket_purchases')->insert([
        'user_id' => $user->id,
        'race_id' => $raceId,
        'ticket_type_id' => $ticketTypeId,
        'buy_type_id' => $buyTypeId,
        'selections' => json_encode(['axis' => [1], 'others' => [2, 3]]),
        'unit_stake' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index'));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('purchases', function ($purchases) {
            expect($purchases[0]['num_combinations'])->toBe(2);

            return true;
        })
    );
});

// ===== 結果未入力のみの絞り込み =====

test('結果未入力で絞り込むと、当日以前（日本時間）で払戻情報が未登録のレースの自分の馬券だけが返る', function () {
    // Arrange: UTC では 2026-04-04、日本時間では 2026-04-05
    $this->travelTo('2026-04-04 16:00:00');
    $user = User::factory()->create();

    $createTicket = fn (array $attributes): int => TicketPurchase::factory()
        ->create(['user_id' => $user->id, ...$attributes])->id;
    $createRace = fn (string $date): int => Race::factory()->create(['race_date' => $date])->id;

    $todayId = $createTicket(['race_id' => $createRace('2026-04-05')]);
    $pastWithPayoutAmountId = $createTicket(['race_id' => $createRace('2026-03-21'), 'payout_amount' => 1170]);

    $createTicket(['race_id' => $createRace('2026-04-06')]);
    $createTicket(['race_id' => null]);
    $createTicket(['race_id' => $createRace('2026-03-22'), 'user_id' => User::factory()->create()->id]);
    $raceWithResultId = $createRace('2026-03-29');
    RacePayout::factory()->create(['race_id' => $raceWithResultId]);
    $createTicket(['race_id' => $raceWithResultId]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index', ['result' => 'missing']));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->component('tickets/index')
        ->where('onlyMissingResult', true)
        ->where('purchases', fn ($purchases) => collect($purchases)->pluck('id')->all() === [$todayId, $pastWithPayoutAmountId])
    );
});

test('result に不正な値を指定した場合は絞り込まれない', function () {
    // Arrange
    $user = User::factory()->create();
    $race = Race::factory()->create();
    RacePayout::factory()->create(['race_id' => $race->id]);
    TicketPurchase::factory()->create(['user_id' => $user->id, 'race_id' => $race->id]);

    // Act
    $response = $this->actingAs($user)->get(route('tickets.index', ['result' => 'invalid']));

    // Assert
    $response->assertInertia(fn (Assert $page) => $page
        ->where('onlyMissingResult', false)
        ->has('purchases', 1)
    );
});

test('結果未入力で絞り込んだ一覧から馬券を削除すると、絞り込んだ一覧に戻る', function () {
    // Arrange
    $user = User::factory()->create();
    $ticket = TicketPurchase::factory()->create(['user_id' => $user->id]);

    // Act
    $response = $this->actingAs($user)
        ->delete(route('tickets.destroy', ['ticket_purchase' => $ticket->id, 'result' => 'missing']));

    // Assert
    $response->assertRedirect(route('tickets.index', ['result' => 'missing']));
    $this->assertDatabaseMissing('ticket_purchases', ['id' => $ticket->id]);
});
