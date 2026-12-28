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

    /** Where new-order emails go. Changed from the Orders page in the dashboard. */
    public static function orderAlertEmail(): ?string
    {
        $email = static::find('order_alert_email') ? static::get('order_alert_email') : 'layeredlyrd@gmail.com';

        return filled($email) ? $email : null;
    }

    /** Used until the times are edited in the dashboard for the first time. */
    private const DEFAULT_DELIVERY_TIMES = ['10-12 AM', '1-3 PM', '3-5 PM', '5-7 PM'];

    /**
     * The delivery times, in display order. "on" is false for a time that's
     * switched off for every day.
     *
     * @return list<array{label: string, on: bool}>
     */
    public static function deliveryTimes(): array
    {
        return json_decode((string) static::get('delivery_times'), true)
            ?: array_map(fn (string $label): array => ['label' => $label, 'on' => true], self::DEFAULT_DELIVERY_TIMES);
    }

    /** @return list<string> Labels of the times customers can pick. */
    public static function offeredDeliveryTimes(): array
    {
        return collect(static::deliveryTimes())->where('on', true)->pluck('label')->all();
    }

    /**
     * Times marked full, by day: ['2026-12-30' => ['3-5 PM']]. Past days
     * are left out.
     *
     * @return array<string, list<string>>
     */
    public static function fullDeliveryTimes(): array
    {
        $today = now('Africa/Cairo')->toDateString();

        return collect(json_decode((string) static::get('delivery_times_full'), true))
            ->filter(fn (array $times, string $date): bool => $date >= $today && $times !== [])
            ->sortKeys()
            ->all();
    }

    /** @param  list<string>  $times */
    public static function markDeliveryTimesFull(string $date, array $times): void
    {
        static::put('delivery_times_full', json_encode([...static::fullDeliveryTimes(), $date => array_values($times)]));
    }

    /**
     * Saves the edited list. A renamed time keeps its "full" days, so
     * "original" is the label each row had before editing.
     *
     * @param  list<array{label: string, on: bool, original?: ?string}>  $times
     */
    public static function saveDeliveryTimes(array $times): void
    {
        $times = collect($times)->map(fn (array $time): array => [...$time, 'label' => trim($time['label'])]);
        $renames = $times->whereNotNull('original')->pluck('label', 'original');

        $full = collect(static::fullDeliveryTimes())
            ->map(fn (array $labels): array => collect($labels)->map(fn (string $label) => $renames->get($label))->filter()->values()->all());

        static::put('delivery_times', $times->map(fn (array $time): array => ['label' => $time['label'], 'on' => (bool) $time['on']])->values()->toJson());
        static::put('delivery_times_full', $full->toJson());
    }
}
