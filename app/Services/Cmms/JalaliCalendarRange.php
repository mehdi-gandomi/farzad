<?php

namespace App\Services\Cmms;

use Carbon\CarbonImmutable;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

/** A half-open window in Tehran civil time. Persisted timestamps remain in application storage time. */
final readonly class JalaliCalendarRange
{
    public const TIMEZONE = 'Asia/Tehran';

    private function __construct(public CarbonImmutable $start, public CarbonImmutable $end) {}

    public static function week(CarbonImmutable $anchor, int $offset = 0): self
    {
        $start = $anchor->setTimezone(self::TIMEZONE)->startOfWeek(CarbonImmutable::SATURDAY)
            ->addWeeks(max(-520, min(520, $offset)));

        return new self($start, $start->addWeek());
    }

    public static function month(CarbonImmutable $anchor, int $offset = 0): self
    {
        $date = Jalalian::fromDateTime($anchor->setTimezone(self::TIMEZONE));
        $index = $date->getYear() * 12 + $date->getMonth() - 1 + max(-120, min(120, $offset));

        return new self(self::monthStart($index), self::monthStart($index + 1));
    }

    private static function monthStart(int $index): CarbonImmutable
    {
        [$year, $month, $day] = CalendarUtils::toGregorian(intdiv($index, 12), $index % 12 + 1, 1);

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, self::TIMEZONE);
    }

    /** @return list<CarbonImmutable> */
    public function days(): array
    {
        $days = [];
        for ($day = $this->start; $day->lt($this->end); $day = $day->addDay()->startOfDay()) {
            $days[] = $day;
        }

        return $days;
    }

    /** @return list<list<CarbonImmutable|null>> */
    public function weekRows(): array
    {
        $padding = ($this->start->dayOfWeek - CarbonImmutable::SATURDAY + 7) % 7;
        $cells = [...array_fill(0, $padding, null), ...$this->days()];
        $cells = [...$cells, ...array_fill(0, (7 - count($cells) % 7) % 7, null)];

        return array_chunk($cells, 7);
    }

    public static function format(CarbonImmutable $date, string $pattern): string
    {
        return CalendarUtils::convertNumbers(Jalalian::fromDateTime($date)->format($pattern));
    }
}
