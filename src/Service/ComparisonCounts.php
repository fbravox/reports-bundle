<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Service;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;

final class ComparisonCounts
{
    /**
     * The field is a trusted DQL expression from the caller, never request input.
     * @return list<int>
     */
    public static function grouped(QueryBuilder $qb, string $dateField, ComparisonPeriod $period): array
    {
        $qb->andWhere($dateField . ' >= :comparisonStart AND ' . $dateField . ' < :comparisonEnd')
            ->setParameter('comparisonStart', $period->start, Types::DATETIME_IMMUTABLE)
            ->setParameter(
                'comparisonEnd',
                $period->buckets[array_key_last($period->buckets)]['end'],
                Types::DATETIME_IMMUTABLE,
            );

        $case = 'CASE';
        foreach ($period->buckets as $index => $bucket) {
            $case .= " WHEN $dateField < :comparisonBoundary$index THEN $index";
            $qb->setParameter('comparisonBoundary' . $index, $bucket['end'], Types::DATETIME_IMMUTABLE);
        }
        $rows = $qb->select($case . ' ELSE 0 END AS bucket, COUNT(' . $qb->getRootAliases()[0] . '.id) AS total')
            ->groupBy('bucket')->getQuery()->getArrayResult();

        $counts = array_fill(0, count($period->buckets), 0);
        foreach ($rows as $row) {
            $counts[(int) $row['bucket']] = (int) $row['total'];
        }

        return $counts;
    }
}
