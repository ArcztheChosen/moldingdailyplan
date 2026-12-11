<?php

declare(strict_types=1);

/**
 * The plant works two 12-hour shifts: Day 07:00-19:00 and Night 19:00-07:00. A shift belongs to the date it STARTED on,
 * so 02:00 on Nov 14 is still the Night shift of Nov 13 (the plan does not reset at midnight).
 */
final class Shift
{
    public const DAY = 'day';
    public const NIGHT = 'night';
    public const PLAN_AHEAD_DAYS = 15; // the Plan: today's shift date + 15 days (the user 2026-12-10; was 4 since 2026-12-04)

    /** @return array{date:string,key:string,label:string,title:string} date = the shift's date (Y-m-d); title = "Friday, November 13 · Day shift" */
    public static function current(?int $now = null): array
    {
        $now ??= time();
        $hour = (int) date('G', $now);
        $day = $hour >= 7 && $hour < 19;
        $start = $hour < 7 ? $now - 86400 : $now; // 00:00-06:59 belongs to yesterday's Night shift

        return self::of(date('Y-m-d', $start), $day ? self::DAY : self::NIGHT);
    }

    /** The shift after the one running now: Night of the same date in a Day shift, Day of the next date in a Night shift. */
    public static function next(?int $now = null): array
    {
        $cur = self::current($now);

        return $cur['key'] === self::DAY
            ? self::of($cur['date'], self::NIGHT)
            : self::of(date('Y-m-d', strtotime($cur['date'] . ' +1 day')), self::DAY);
    }

    /**
     * A picked date + Day/Night, kept to what may be picked (the Lab, the user 2026-11-26; the Plan passes $aheadDays): any shift of
     * today or an earlier date, or the next shift; a later or broken date gives the shift running now.
     */
    public static function pick(string $date, string $key, ?int $now = null, int $aheadDays = 0): array
    {
        $cur = self::current($now);
        $next = self::next($now);
        $key = $key === self::NIGHT ? self::NIGHT : self::DAY;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            return $cur;
        }
        if ($date <= $cur['date'] || ($aheadDays > 0 && $date <= self::lastPlanDate($now, $aheadDays))) { // $aheadDays: the Plan's planning ahead
            return self::of($date, $key);
        }

        return $date === $next['date'] ? $next : $cur; // the next date: only its first shift, never further ahead
    }

    /** The last date the Plan may be opened and edited: the planners plan ahead (the user 2026-12-04: Monday 7 -> up to 11, Day and Night). */
    public static function lastPlanDate(?int $now = null, int $aheadDays = self::PLAN_AHEAD_DAYS): string
    {
        return date('Y-m-d', strtotime(self::current($now)['date'] . ' +' . $aheadDays . ' days'));
    }

    /** The shift before: Day -> the Night of the day before, Night -> the Day of the same date. */
    public static function previous(array $shift): array
    {
        return $shift['key'] === self::NIGHT ? self::of($shift['date'], self::DAY) : self::of(date('Y-m-d', strtotime($shift['date'] . ' -1 day')), self::NIGHT);
    }

    /** The same array for any shift (a past shift on the Dashboard). */
    public static function of(string $date, string $key): array
    {
        $label = $key === self::DAY ? 'Day shift' : 'Night shift';

        return ['date' => $date, 'key' => $key, 'label' => $label, 'title' => date('l, F j', strtotime($date)) . ' · ' . $label];
    }

    /** [start, end) datetimes of a shift: Day 07:00–19:00, Night 19:00–07:00 of the next date. */
    public static function bounds(array $shift): array
    {
        return $shift['key'] === self::DAY
            ? [$shift['date'] . ' 07:00:00', $shift['date'] . ' 19:00:00']
            : [$shift['date'] . ' 19:00:00', date('Y-m-d', strtotime($shift['date'] . ' +1 day')) . ' 07:00:00'];
    }
}
