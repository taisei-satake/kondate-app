<?php

namespace Tests\Feature;

use App\Models\CookingLog;
use App\Models\Dish;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookingLogFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_shows_all_user_logs_between_seven_days_before_and_after_today(): void
    {
        $this->travelTo('2026-06-14');
        $user = User::factory()->create();
        $this->createDishWithLog($user, '先週の日曜', '2026-06-07');
        $this->createDishWithLog($user, '今日の昼食', '2026-06-14');
        $this->createDishWithLog($user, '今日の夕食', '2026-06-14');
        $this->createDishWithLog($user, '来週の日曜', '2026-06-21');
        $this->createDishWithLog($user, '範囲前', '2026-06-06');
        $this->createDishWithLog($user, '範囲後', '2026-06-22');
        $this->createDishWithLog(User::factory()->create(), '他のユーザーの料理', '2026-06-14');

        $this->actingAs($user)
            ->get(route('cooking-logs.index'))
            ->assertOk()
            ->assertSee(route('cooking-logs.index'), false)
            ->assertSeeTextInOrder([
                '2026/06/07（日）',
                '2026/06/14（日）',
                '2026/06/21（日）',
            ])
            ->assertSeeText('先週の日曜')
            ->assertSeeText('今日の昼食')
            ->assertSeeText('今日の夕食')
            ->assertSeeText('来週の日曜')
            ->assertDontSeeText('範囲前')
            ->assertDontSeeText('範囲後')
            ->assertDontSeeText('他のユーザーの料理');
    }

    public function test_calendar_shows_a_delete_action_for_each_cooking_log(): void
    {
        $this->travelTo('2026-06-14');
        $user = User::factory()->create();
        $dish = $this->createDish($user, '記録した料理');
        $logToDelete = $dish->cookingLogs()->create(['cooked_at' => '2026-06-14']);
        $logToKeep = $dish->cookingLogs()->create(['cooked_at' => '2026-06-14']);

        $this->actingAs($user)
            ->get(route('cooking-logs.index'))
            ->assertOk()
            ->assertSee(route('cooking-logs.destroy', $logToDelete), false)
            ->assertSee(route('cooking-logs.destroy', $logToKeep), false)
            ->assertSee('取り消す');
    }

    public function test_owner_can_delete_one_cooking_log_from_the_calendar(): void
    {
        $user = User::factory()->create();
        $dish = $this->createDish($user, '記録した料理');
        $logToDelete = $dish->cookingLogs()->create(['cooked_at' => now()->toDateString()]);
        $logToKeep = $dish->cookingLogs()->create(['cooked_at' => now()->toDateString()]);

        $this->actingAs($user)
            ->from(route('cooking-logs.index'))
            ->delete(route('cooking-logs.destroy', $logToDelete))
            ->assertRedirect(route('cooking-logs.index'))
            ->assertSessionHas('status', '調理記録を取り消しました！');

        $this->assertDatabaseMissing('cooking_logs', ['id' => $logToDelete->id]);
        $this->assertDatabaseHas('cooking_logs', ['id' => $logToKeep->id]);
    }

    public function test_user_cannot_delete_another_users_cooking_log(): void
    {
        $dish = $this->createDish(User::factory()->create(), '他人の料理');
        $cookingLog = $dish->cookingLogs()->create(['cooked_at' => '2026-06-14']);
        $anotherUser = User::factory()->create();

        $this->actingAs($anotherUser)
            ->delete(route('cooking-logs.destroy', $cookingLog))
            ->assertForbidden();

        $this->assertDatabaseHas('cooking_logs', ['id' => $cookingLog->id]);
    }

    private function createDishWithLog(User $user, string $name, string $cookedAt): CookingLog
    {
        $dish = $this->createDish($user, $name);

        return $dish->cookingLogs()->create(['cooked_at' => $cookedAt]);
    }

    private function createDish(User $user, string $name): Dish
    {
        return $user->dishes()->create([
            'name' => $name,
            'is_spring' => false,
            'is_summer' => false,
            'is_autumn' => false,
            'is_winter' => false,
        ]);
    }
}
