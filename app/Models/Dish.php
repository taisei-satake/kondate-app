<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
    ];
    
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
        return Attribute::get(function(): ?int {
            if (!$this->latestCookingLog) {
                return null;
            }

            return (int) Carbon::parse($this->latestCookingLog->cooked_at)
                ->startOfDay()
                ->diffInDays(Carbon::today());
        });
    }
}
