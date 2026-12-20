<?php

namespace App\Support\Sla;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class BusinessCalendar
{
    /**
     * Add $days business days to $start, counted in $tz, skipping weekend ISO weekdays (1=Mon..7=Sun)
     * and holiday dates ('Y-m-d'). Time of day is preserved. Returns UTC.
     *
     * @param int[]    $weekend
     * @param string[] $holidays
     */
    public static function add(CarbonInterface $start, int $days, string $tz, array $weekend, array $holidays = []): CarbonImmutable
    {
        $d = CarbonImmutable::instance($start)->setTimezone($tz);
        $hol = array_flip($holidays);
        $guard = 0;
        while ($days > 0 && $guard++ < 4000) {
            $d = $d->addDay();
            if (! in_array($d->dayOfWeekIso, $weekend, true) && ! isset($hol[$d->format('Y-m-d')])) {
                $days--;
            }
        }

        return $d->utc();
    }
}
