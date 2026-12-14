<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Service;

final class ReportPagination
{
    /** @return array{total:int,page:int,pages:int,offset:int} */
    public static function forTotal(int $total, int $requestedPage, int $limit): array
    {
        $pages = max(1, intdiv($total, $limit) + (int) ($total % $limit !== 0));
        $page = min($pages, max(1, $requestedPage));

        return ['total' => $total, 'page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $limit];
    }
}
