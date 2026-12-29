<?php

namespace App\Support;

use Carbon\CarbonInterface;

/* Dates and delivery times the way they're said in Egypt, for the Arabic
   emails. The storefront does the same in js/i18n.js: keep the two alike. */
class Arabic
{
    private const DAYS = ['الحد', 'الاتنين', 'التلات', 'الأربع', 'الخميس', 'الجمعة', 'السبت'];

    private const MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    /** "الأربع 30 ديسمبر" */
    public static function date(CarbonInterface $date): string
    {
        return self::DAYS[$date->dayOfWeek].' '.$date->day.' '.self::MONTHS[$date->month - 1];
    }

    /** "3-5 PM" becomes "3 - 5 العصر". Anything written another way stays as it is. */
    public static function timeSlot(string $slot): string
    {
        if (! preg_match('/^(\d+) ?(AM|PM)? ?- ?(\d+) ?(AM|PM)$/i', trim($slot), $m)) {
            return $slot;
        }

        $isPm = fn (string $half): bool => strtoupper($half) === 'PM';
        $start = ((int) $m[1] % 12) + ($isPm($m[2] ?: $m[4]) ? 12 : 0);
        $end = ((int) $m[3] % 12) + ($isPm($m[4]) ? 12 : 0);
        if ($end < $start) {
            $end += 12; // "10-12 AM" ends at noon
        }

        return $start < 12 && $end >= 12
            ? "{$m[1]} الصبح - {$m[3]} ".self::partOfDay($end)
            : "{$m[1]} - {$m[3]} ".self::partOfDay($start);
    }

    private static function partOfDay(int $hour): string
    {
        return match (true) {
            $hour < 12 => 'الصبح',
            $hour < 15 => 'الضهر',
            $hour < 17 => 'العصر',
            $hour < 19 => 'المغرب',
            default => 'بالليل',
        };
    }
}
