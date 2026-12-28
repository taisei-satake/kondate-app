<?php

namespace Tests\Feature;

use App\Models\CookingLog;
use App\Models\Dish;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DishFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public static function monthsAndSeasons(): array
    {
        return [
            'january is winter' => [1, 'is_winter', 'is_autumn'],
            'february is winter' => [2, 'is_winter', 'is_autumn'],
            'march is winter' => [3, 'is_winter', 'is_spring'],
            'april is spring' => [4, 'is_spring', 'is_winter'],
            'may is spring' => [5, 'is_spring', 'is_summer'],
            'june is spring' => [6, 'is_spring', 'is_summer'],
            'july is summer' => [7, 'is_summer', 'is_spring'],
            'august is summer' => [8, 'is_summer', 'is_autumn'],
            'september is summer' => [9, 'is_summer', 'is_autumn'],
            'october is autumn' => [10, 'is_autumn', 'is_summer'],
            'november is autumn' => [11, 'is_autumn', 'is_winter'],
            'december is autumn' => [12, 'is_autumn', 'is_winter'],
        ];
    }

    #[DataProvider('monthsAndSeasons')]
    public function test_default_list_includes_current_season_and_year_round_dishes(
        int $month,
        string $currentSeason,
        string $otherSeason,
    ): void {
        $this->travelTo(now()->setDate(2026, $month, 15)->startOfDay());
        $user = User::factory()->create();
        $currentDish = $this->createDish($user, 'Current season', [$currentSeason => true]);
        $otherDish = $this->createDish($user, 'Other season', [$otherSeason => true]);
        $yearRoundDish = $this->createDish($user, 'Year round');

        $this->actingAs($user)
            ->get(route('dishes.index'))
            ->assertOk()
            ->assertSeeText($currentDish->name)
            ->assertSeeText($yearRoundDish->name)
            ->assertDontSeeText($otherDish->name);
    }

    public function test_all_query_parameter_includes_dishes_outside_the_current_season(): void
    {
        $this->travelTo('2026-04-15');
        $user = User::factory()->create();
        $summerDish = $this->createDish($user, 'Summer dish', ['is_summer' => true]);

        $this->actingAs($user)
            ->get(route('dishes.index'))
            ->assertDontSeeText($summerDish->name);

        $this->get(route('dishes.index', ['all' => 1]))
            ->assertOk()
            ->assertSeeText($summerDish->name)
            ->assertSee('現在の季節に絞る');
    }

    public function test_store_saves_multiple_selected_seasons(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('dishes.store'), [
            'name' => '季節料理',
            'is_autumn' => '1',
            'is_winter' => '1',
        ]);

        $response->assertRedirect(route('dishes.index'));

        $this->assertDatabaseHas('dishes', [
            'user_id' => $user->id,
            'name' => '季節料理',
            'is_spring' => false,
            'is_summer' => false,
            'is_autumn' => true,
            'is_winter' => true,
        ]);
    }

    public function test_store_defaults_unselected_seasons_to_false(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('dishes.store'), ['name' => '通年料理'])
            ->assertRedirect(route('dishes.index'));

        $this->assertDatabaseHas('dishes', [
            'user_id' => $user->id,
            'name' => '通年料理',
            'is_spring' => false,
            'is_summer' => false,
            'is_autumn' => false,
            'is_winter' => false,
        ]);
    }

    public function test_record_cooked_saves_the_submitted_date(): void
    {
        $this->travelTo('2026-12-26');
        $dish = $this->createDish(User::factory()->create(), '日付指定の料理');

        $response = $this->actingAs($dish->user)->post(route('dishes.cooked', $dish), [
            'cooked_at' => '2026-04-12',
        ]);

        $response->assertRedirect(route('dishes.index'));

        $cookingLog = CookingLog::query()
            ->where('dish_id', $dish->id)
            ->firstOrFail();

        $this->assertSame('2026-04-12', $cookingLog->cooked_at->toDateString());
    }

    public function test_record_cooked_defaults_to_today_when_date_is_omitted(): void
    {
        $this->travelTo('2026-12-26');
        $dish = $this->createDish(User::factory()->create(), '今日の料理');

        $this->actingAs($dish->user)
            ->post(route('dishes.cooked', $dish))
            ->assertRedirect(route('dishes.index'));

        $cookingLog = CookingLog::query()
            ->where('dish_id', $dish->id)
            ->firstOrFail();

        $this->assertSame('2026-12-26', $cookingLog->cooked_at->toDateString());
    }

    public function test_record_cooked_rejects_an_invalid_date_without_creating_a_log(): void
    {
        $dish = $this->createDish(User::factory()->create(), '日付検証の料理');

        $this->actingAs($dish->user)
            ->from(route('dishes.index'))
            ->post(route('dishes.cooked', $dish), ['cooked_at' => 'not-a-date'])
            ->assertSessionHasErrors('cooked_at')
            ->assertRedirect(route('dishes.index'));

        $this->assertDatabaseCount('cooking_logs', 0);
    }

    public function test_index_shows_date_registration_form_without_quick_cook_button(): void
    {
        $this->travelTo('2026-12-26');
        $user = User::factory()->create();
        $this->createDish($user, '秋冬料理', ['is_autumn' => true, 'is_winter' => true]);
        $this->createDish($user, '通年料理', [
            'memo' => '料理一覧には表示しないメモ',
            'recipe_url' => 'https://example.com/recipe',
        ]);

        $this->actingAs($user)
            ->get(route('dishes.index', ['all' => 1]))
            ->assertOk()
            ->assertSeeText('秋・冬')
            ->assertSeeText('通年')
            ->assertSee('type="date"', false)
            ->assertSee('value="2026-12-26"', false)
            ->assertSeeText('日付を登録')
            ->assertDontSeeText('料理一覧には表示しないメモ')
            ->assertDontSee('https://example.com/recipe', false)
            ->assertDontSeeText('＋ 献立に追加')
            ->assertDontSeeText('献立に追加済み')
            ->assertDontSeeText('今日作った！')
            ->assertDontSeeText('日付を記録');
    }

    public function test_today_menu_shows_logs_for_today_even_if_they_were_registered_earlier(): void
    {
        $this->travelTo('2026-06-14');
        $user = User::factory()->create();
        $todaysDish = $this->createDish($user, '季節外の今日の料理', [
            'is_winter' => true,
            'memo' => '前日に準備した内容',
            'recipe_url' => 'https://example.com/todays-recipe',
        ]);
        $todaysLog = $todaysDish->cookingLogs()->create(['cooked_at' => '2026-06-14']);
        $todaysLog->forceFill(['created_at' => now()->subDay()])->save();
        $yesterdaysDish = $this->createDish($user, '昨日の料理', ['is_winter' => true]);
        $yesterdaysDish->cookingLogs()->create(['cooked_at' => '2026-06-13']);
        $otherUsersDish = $this->createDish(User::factory()->create(), '他のユーザーの料理', ['is_winter' => true]);
        $otherUsersDish->cookingLogs()->create(['cooked_at' => '2026-06-14']);

        $this->actingAs($user)
            ->get(route('dishes.index'))
            ->assertOk()
            ->assertSeeText('今日の献立')
            ->assertSeeText('季節外の今日の料理')
            ->assertSeeText('前日に準備した内容')
            ->assertSee('https://example.com/todays-recipe', false)
            ->assertSee(route('dishes.today-menu.destroy', $todaysLog), false)
            ->assertSeeText('取り消す')
            ->assertDontSeeText('メモ')
            ->assertDontSeeText('昨日の料理')
            ->assertDontSeeText('他のユーザーの料理')
            ->assertDontSeeText('今日の献立はまだ登録されていません。');
    }

    public function test_today_menu_shows_an_empty_message_when_no_logs_are_registered_for_today(): void
    {
        $this->travelTo('2026-06-14');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dishes.index'))
            ->assertOk()
            ->assertSeeText('今日の献立')
            ->assertSeeText('今日の献立はまだ登録されていません。');
    }

    public function test_record_cooked_does_not_duplicate_a_dish_for_the_same_date(): void
    {
        $this->travelTo('2026-06-14');
        $user = User::factory()->create();
        $dish = $this->createDish($user, '今日の料理');

        $this->actingAs($user)
            ->post(route('dishes.cooked', $dish), ['cooked_at' => '2026-06-14'])
            ->assertRedirect(route('dishes.index'));

        $this->post(route('dishes.cooked', $dish), ['cooked_at' => '2026-06-14'])
            ->assertRedirect(route('dishes.index'));

        $this->assertDatabaseCount('cooking_logs', 1);
    }

    public function test_owner_can_remove_a_cooking_log_from_todays_menu(): void
    {
        $this->travelTo('2026-06-14');
        $user = User::factory()->create();
        $dish = $this->createDish($user, '献立から外す料理');
        $cookingLog = $dish->cookingLogs()->create(['cooked_at' => '2026-06-14']);

        $this->actingAs($user)
            ->delete(route('dishes.today-menu.destroy', $cookingLog))
            ->assertRedirect(route('dishes.index'))
            ->assertSessionHas('status', '今日の献立から取り消しました！');

        $this->assertDatabaseMissing('cooking_logs', ['id' => $cookingLog->id]);
    }

    public function test_user_cannot_remove_another_users_cooking_log_from_todays_menu(): void
    {
        $dish = $this->createDish(User::factory()->create(), '他人の献立');
        $cookingLog = $dish->cookingLogs()->create(['cooked_at' => today()->toDateString()]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('dishes.today-menu.destroy', $cookingLog))
            ->assertForbidden();

        $this->assertDatabaseHas('cooking_logs', ['id' => $cookingLog->id]);
    }

    public function test_today_menu_cannot_remove_a_log_for_another_date(): void
    {
        $dish = $this->createDish(User::factory()->create(), '別日付の料理');
        $cookingLog = $dish->cookingLogs()->create(['cooked_at' => today()->subDay()->toDateString()]);

        $this->actingAs($dish->user)
            ->delete(route('dishes.today-menu.destroy', $cookingLog))
            ->assertNotFound();

        $this->assertDatabaseHas('cooking_logs', ['id' => $cookingLog->id]);
    }

    public function test_index_displays_future_and_past_cooking_dates_without_negative_days(): void
    {
        $this->travelTo('2026-12-14');
        $user = User::factory()->create();
        $pastDish = $this->createDish($user, '過去の料理');
        $futureDish = $this->createDish($user, '予定の料理');
        $pastDish->cookingLogs()->create(['cooked_at' => '2026-12-13']);
        $futureDish->cookingLogs()->create(['cooked_at' => '2026-12-15']);

        $this->actingAs($user)
            ->get(route('dishes.index', ['all' => 1]))
            ->assertOk()
            ->assertSeeText('調理：1日前')
            ->assertSeeText('調理：1日後')
            ->assertDontSeeText('最終調理');
    }

    public function test_user_cannot_record_cooking_for_another_users_dish(): void
    {
        $dish = $this->createDish(User::factory()->create(), '他人の料理');
        $anotherUser = User::factory()->create();

        $this->actingAs($anotherUser)
            ->post(route('dishes.cooked', $dish), ['cooked_at' => '2026-04-12'])
            ->assertForbidden();

        $this->assertDatabaseCount('cooking_logs', 0);
    }

    public function test_owner_can_open_dish_edit_form_with_existing_values(): void
    {
        $user = User::factory()->create();
        $dish = $this->createDish($user, '編集前の料理', [
            'category' => '肉料理',
            'memo' => 'メモ',
            'is_spring' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dishes.edit', $dish))
            ->assertOk()
            ->assertSee('編集前の料理')
            ->assertSee('value="肉料理"', false)
            ->assertSee(route('dishes.destroy', $dish), false)
            ->assertSeeText('料理を削除')
            ->assertSee('メモ');
    }

    public function test_owner_can_update_dish_details(): void
    {
        $user = User::factory()->create();
        $dish = $this->createDish($user, '編集前の料理');

        $this->actingAs($user)
            ->put(route('dishes.update', $dish), [
                'name' => '編集後の料理',
                'category' => '魚料理',
                'memo' => '更新したメモ',
                'is_summer' => '1',
            ])
            ->assertRedirect(route('dishes.index'))
            ->assertSessionHas('status', '料理を更新しました！');

        $this->assertDatabaseHas('dishes', [
            'id' => $dish->id,
            'name' => '編集後の料理',
            'category' => '魚料理',
            'memo' => '更新したメモ',
            'is_spring' => false,
            'is_summer' => true,
        ]);
    }

    public function test_owner_can_delete_a_dish_and_its_cooking_logs(): void
    {
        $user = User::factory()->create();
        $dish = $this->createDish($user, '削除する料理');
        $cookingLog = $dish->cookingLogs()->create(['cooked_at' => '2026-12-28']);

        $this->actingAs($user)
            ->delete(route('dishes.destroy', $dish))
            ->assertRedirect(route('dishes.index'))
            ->assertSessionHas('status', '料理を削除しました！');

        $this->assertDatabaseMissing('dishes', ['id' => $dish->id]);
        $this->assertDatabaseMissing('cooking_logs', ['id' => $cookingLog->id]);
    }

    public function test_user_cannot_delete_another_users_dish(): void
    {
        $dish = $this->createDish(User::factory()->create(), '他人の料理');
        $anotherUser = User::factory()->create();

        $this->actingAs($anotherUser)
            ->delete(route('dishes.destroy', $dish))
            ->assertForbidden();

        $this->assertDatabaseHas('dishes', [
            'id' => $dish->id,
            'name' => '他人の料理',
        ]);
    }

    public function test_user_cannot_open_another_users_dish_edit_form(): void
    {
        $dish = $this->createDish(User::factory()->create(), '他人の料理');
        $anotherUser = User::factory()->create();

        $this->actingAs($anotherUser)
            ->get(route('dishes.edit', $dish))
            ->assertForbidden();
    }

    public function test_user_cannot_update_another_users_dish(): void
    {
        $dish = $this->createDish(User::factory()->create(), '他人の料理');
        $anotherUser = User::factory()->create();

        $this->actingAs($anotherUser)
            ->put(route('dishes.update', $dish), ['name' => '不正な更新'])
            ->assertForbidden();

        $this->assertDatabaseHas('dishes', [
            'id' => $dish->id,
            'name' => '他人の料理',
        ]);
    }

    private function createDish(User $user, string $name, array $attributes = []): Dish
    {
        return $user->dishes()->create(array_merge([
            'name' => $name,
            'is_spring' => false,
            'is_summer' => false,
            'is_autumn' => false,
            'is_winter' => false,
        ], $attributes));
    }
}
