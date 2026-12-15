<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

final class ComparisonPeriod
{
    /** @param non-empty-list<array{label:string,end:DateTimeImmutable}> $buckets */
    private function __construct(
        public readonly DateTimeImmutable $start,
        public readonly array $buckets,
    ) {
    }

    public static function fromDates(DateTimeInterface $first, DateTimeInterface $last, DateTimeZone $zone): self
    {
        $start = new DateTimeImmutable($first->format('Y-m-d') . ' 00:00:00', $zone);
        $end = new DateTimeImmutable($last->format('Y-m-d') . ' 00:00:00', $zone);
        if ($start > $end) {
            throw new InvalidArgumentException('invalid_dates');
        }

        $utc = new DateTimeZone('UTC');
        $endExclusive = $end->modify('+1 day')->setTime(0, 0);
        $monthly = $start->diff($end)->days > 31;
        $buckets = [];
        for ($cursor = $start; $cursor < $endExclusive; $cursor = $next) {
            if (count($buckets) === 120) {
                throw new InvalidArgumentException('range_too_long');
            }
            $next = $cursor->modify($monthly ? 'first day of next month' : '+1 day')->setTime(0, 0);
            $buckets[] = [
                'label' => $cursor->format($monthly ? 'm/Y' : 'd/m'),
                'end' => min($next, $endExclusive)->setTimezone($utc),
            ];
        }

        return new self($start->setTimezone($utc), $buckets);
    }
}
