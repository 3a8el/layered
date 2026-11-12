<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Simple key/value store for site-wide settings managed from the dashboard.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::find($key)?->value ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * When the kitchen is fully booked: the first date it can deliver
     * again. Every delivery date before it is blocked for every product.
     * Null when the kitchen isn't marked full. The date is kept even while
     * switched off, so switching back on pre-fills the last one used.
     */
    public static function kitchenAvailableFrom(): ?Carbon
    {
        if (static::get('kitchen_full') !== '1') {
            return null;
        }

        $date = static::get('kitchen_available_from');

        return $date ? Carbon::parse($date)->startOfDay() : null;
    }
}
