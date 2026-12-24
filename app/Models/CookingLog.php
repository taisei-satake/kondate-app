<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CookingLog extends Model
{
    protected $fillable = [
        'dish_id',
        'cooked_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'cooked_at' => 'date',
        ];
    }

    public function dish(): BelongsTo
    {
        return $this->belongsTo(Dish::class);
    }
}
