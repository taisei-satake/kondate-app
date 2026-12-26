<?php

namespace Tests\Unit;

use App\Models\Dish;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DishTest extends TestCase
{
    use LazilyRefreshDatabase;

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

    public function test_days_since_last_cooked_is_null_without_cooking_history(): void
    {
        $dish = $this->createDish(User::factory()->create(), '調理履歴なし');

        $this->assertNull($dish->days_since_last_cooked);
    }

    public function test_days_since_last_cooked_returns_three_for_a_cooking_log_from_three_days_ago(): void
    {
        $this->travelTo('2026-04-15');
        $dish = $this->createDish(User::factory()->create(), '3日前に調理');
        $dish->cookingLogs()->create(['cooked_at' => '2026-04-12']);

        $this->assertSame(3, $dish->days_since_last_cooked);
    }

    public function test_days_since_last_cooked_returns_negative_one_for_a_cooking_log_tomorrow(): void
    {
        $this->travelTo('2026-04-15');
        $dish = $this->createDish(User::factory()->create(), '明日調理予定');
        $dish->cookingLogs()->create(['cooked_at' => '2026-04-16']);

        $this->assertSame(-1, $dish->days_since_last_cooked);
    }

    #[DataProvider('monthsAndSeasons')]
    public function test_current_season_scope_includes_matching_and_year_round_dishes(
        int $month,
        string $currentSeason,
        string $otherSeason,
    ): void {
        $this->travelTo("2026-{$month}-15");
        $user = User::factory()->create();
        $currentDish = $this->createDish($user, '季節の料理', [$currentSeason => true]);
        $this->createDish($user, '別の季節の料理', [$otherSeason => true]);
        $yearRoundDish = $this->createDish($user, '通年の料理');

        $dishes = Dish::currentSeason()->orderBy('id')->pluck('id')->all();

        $this->assertSame([$currentDish->id, $yearRoundDish->id], $dishes);
    }

    /**
     * @param  array{is_spring?: bool, is_summer?: bool, is_autumn?: bool, is_winter?: bool}  $seasonFlags
     */
    private function createDish(User $user, string $name, array $seasonFlags = []): Dish
    {
        return $user->dishes()->create(array_merge([
            'name' => $name,
            'is_spring' => false,
            'is_summer' => false,
            'is_autumn' => false,
            'is_winter' => false,
        ], $seasonFlags));
    }
}
