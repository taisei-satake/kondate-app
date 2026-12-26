<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dish extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'category',
        'recipe_url',
        'memo',
        'is_spring',
        'is_summer',
        'is_autumn',
        'is_winter',
    ];

    protected function casts(): array
    {
        return [
            'is_spring' => 'boolean',
            'is_summer' => 'boolean',
            'is_autumn' => 'boolean',
            'is_winter' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cookingLogs(): HasMany
    {
        return $this->hasMany(CookingLog::class);
    }

    public function latestCookingLog(): HasOne
    {
        return $this->HasOne(CookingLog::class)->latestOfMany('cooked_at');
    }

    protected function daysSinceLastCooked(): Attribute
    {
        return Attribute::get(function (): ?int {
            if (! $this->latestCookingLog) {
                return null;
            }

            return (int) Carbon::parse($this->latestCookingLog->cooked_at)
                ->startOfDay()
                ->diffInDays(Carbon::today(), false);
        });
    }

    #[Scope]
    protected function currentSeason(Builder $query): void
    {
        $season = match (now()->month) {
            4, 5, 6 => 'is_spring',
            7, 8, 9 => 'is_summer',
            10, 11, 12 => 'is_autumn',
            default => 'is_winter',
        };

        $query->where(function (Builder $query) use ($season): void {
            $query->where($season, true)
                ->orWhere(function (Builder $query): void {
                    $query->where('is_spring', false)
                        ->where('is_summer', false)
                        ->where('is_autumn', false)
                        ->where('is_winter', false);
                });
        });
    }
}
