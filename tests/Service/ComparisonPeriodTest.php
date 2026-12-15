<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Tests\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Novosga\ReportsBundle\Service\ComparisonPeriod;
use PHPUnit\Framework\TestCase;

final class ComparisonPeriodTest extends TestCase
{
    public function testLocalMidnightAcrossClockChange(): void
    {
        $period = ComparisonPeriod::fromDates(
            new DateTimeImmutable('2026-03-07'),
            new DateTimeImmutable('2026-03-09'),
            new DateTimeZone('America/New_York'),
        );

        self::assertSame('2026-03-07 05:00', $period->start->format('Y-m-d H:i'));
        self::assertSame(['07/03', '08/03', '09/03'], array_column($period->buckets, 'label'));
        self::assertSame('2026-03-09 04:00', $period->buckets[1]['end']->format('Y-m-d H:i'));
    }

    public function testMonthlyBucketsKeepExactPartialBounds(): void
    {
        $period = ComparisonPeriod::fromDates(
            new DateTimeImmutable('2026-01-20'),
            new DateTimeImmutable('2026-03-03'),
            new DateTimeZone('America/Sao_Paulo'),
        );

        self::assertSame('2026-01-20 03:00', $period->start->format('Y-m-d H:i'));
        self::assertSame(['01/2026', '02/2026', '03/2026'], array_column($period->buckets, 'label'));
        self::assertSame('2026-03-04 03:00', $period->buckets[2]['end']->format('Y-m-d H:i'));
    }

    public function testRejectsInvalidInterval(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ComparisonPeriod::fromDates(
            new DateTimeImmutable('2026-03-03'),
            new DateTimeImmutable('2026-01-20'),
            new DateTimeZone('UTC'),
        );
    }
}
