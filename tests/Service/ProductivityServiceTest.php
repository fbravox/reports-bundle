<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Tests\Service;

use Novosga\ReportsBundle\Service\ProductivityService;
use Novosga\ReportsBundle\Service\ReportPagination;
use PHPUnit\Framework\TestCase;

final class ProductivityServiceTest extends TestCase
{
    public function testOperatorPercentagesUseTheEntirePeriodEvenAfterPagination(): void
    {
        $summary = ProductivityService::operatorSummary([
            ['login' => 'a', 'nome' => 'A', 'sobrenome' => 'Teste', 'total' => '3'],
            ['login' => 'b', 'nome' => 'B', 'sobrenome' => 'Teste', 'total' => '1'],
        ]);
        $page = ReportPagination::forTotal(count($summary['rows']), 2, 1);

        self::assertSame(4, $summary['total']);
        self::assertSame(25.0, $summary['rows'][$page['offset']]['percentage']);
        self::assertSame(['rows' => [], 'total' => 0], ProductivityService::operatorSummary([]));
    }

    public function testSubservicesAreGroupedWithoutInflatingEntryServiceTotals(): void
    {
        $rows = ProductivityService::groupServices(
            [['id' => 7, 'name' => 'Entry', 'total' => '3']],
            [
                ['parentId' => 9, 'parentName' => 'Other', 'name' => 'External', 'total' => '4'],
                ['parentId' => 7, 'parentName' => 'Entry', 'name' => 'Internal', 'total' => '2'],
            ],
        );

        self::assertSame([7, 9], array_column($rows, 'id'));
        self::assertSame([3, 0], array_column($rows, 'total'));
        self::assertSame([['name' => 'External', 'total' => 4]], $rows[1]['subservices']);
    }
}
