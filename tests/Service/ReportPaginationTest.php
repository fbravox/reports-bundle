<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Tests\Service;

use Novosga\ReportsBundle\Service\ReportPagination;
use PHPUnit\Framework\TestCase;

final class ReportPaginationTest extends TestCase
{
    public function testEmptyAndInvalidPageRemainOnFirstPage(): void
    {
        self::assertSame(['total' => 0, 'page' => 1, 'pages' => 1, 'offset' => 0], ReportPagination::forTotal(0, 7, 1000));
        self::assertSame(1, ReportPagination::forTotal(1001, -9, 1000)['page']);
    }

    public function testTotalAndOffsetsAcrossPages(): void
    {
        self::assertSame(['total' => 2001, 'page' => 2, 'pages' => 3, 'offset' => 1000], ReportPagination::forTotal(2001, 2, 1000));
        self::assertSame(['total' => 2001, 'page' => 3, 'pages' => 3, 'offset' => 2000], ReportPagination::forTotal(2001, PHP_INT_MAX, 1000));
        self::assertSame(2, ReportPagination::forTotal(2000, 2, 1000)['pages']);
    }
}
