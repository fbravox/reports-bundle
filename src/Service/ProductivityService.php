<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Service;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Novosga\Entity\UnidadeInterface;
use Novosga\Entity\UsuarioInterface;
use Novosga\Repository\ViewAtendimentoCodificadoRepositoryInterface;
use Novosga\Repository\ViewAtendimentoRepositoryInterface;
use Novosga\Service\AtendimentoServiceInterface;

final class ProductivityService
{
    private const PAGE_SIZE = 1000;

    public function __construct(
        private readonly ViewAtendimentoRepositoryInterface $attendances,
        private readonly ViewAtendimentoCodificadoRepositoryInterface $performedServices,
    ) {
    }

    /** @return array<string, mixed> */
    public function report(
        UnidadeInterface $unit,
        ?UsuarioInterface $user,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        int $page,
    ): array {
        $data = [
            'unidade' => $unit->getNome(),
            'usuario' => $user,
        ];
        $qb = $this->attendances->createQueryBuilder('a');
        $this->scope($qb, $unit, $user, $start, $end);

        if ($user === null) {
            $rows = $qb->select('u.login, u.nome, u.sobrenome, COUNT(a.id) AS total')
                ->innerJoin('a.usuario', 'u')
                ->groupBy('u.id, u.login, u.nome, u.sobrenome')
                ->orderBy('u.nome', 'ASC')->addOrderBy('u.sobrenome', 'ASC')->addOrderBy('u.id', 'ASC')
                ->getQuery()->getArrayResult();
            $summary = self::operatorSummary($rows);
            $pagination = ReportPagination::forTotal(count($summary['rows']), $page, self::PAGE_SIZE);

            return $data + [
                'total' => $summary['total'],
                'rows' => array_slice($summary['rows'], $pagination['offset'], self::PAGE_SIZE),
                'pagination' => $pagination,
            ];
        }

        $services = $qb->select('s.id, s.nome AS name, COUNT(a.id) AS total')
            ->innerJoin('a.servico', 's')
            ->groupBy('s.id, s.nome')
            ->getQuery()->getArrayResult();
        $qb = $this->performedServices->createQueryBuilder('c')->innerJoin('c.atendimento', 'a');
        $this->scope($qb, $unit, $user, $start, $end);
        $performed = $qb->select('p.id AS parentId, p.nome AS parentName, s.nome AS name, COUNT(s.id) AS total')
            ->innerJoin('c.servico', 's')
            ->innerJoin('s.mestre', 'p')
            ->groupBy('p.id, p.nome, s.id, s.nome')
            ->orderBy('s.nome', 'ASC')->addOrderBy('s.id', 'ASC')
            ->getQuery()->getArrayResult();
        $rows = self::groupServices($services, $performed);
        $pagination = ReportPagination::forTotal(count($rows), $page, self::PAGE_SIZE);

        return $data + [
            'total' => array_sum(array_column($services, 'total')),
            'rows' => array_slice($rows, $pagination['offset'], self::PAGE_SIZE),
            'pagination' => $pagination,
        ];
    }

    /** @param list<array{login:string,nome:string,sobrenome:string,total:int|string}> $rows
     * @return array{total:int,rows:list<array{login:string,nome:string,sobrenome:string,total:int,percentage:float}>}
     */
    public static function operatorSummary(array $rows): array
    {
        $total = (int) array_sum(array_column($rows, 'total'));
        foreach ($rows as &$row) {
            $row['total'] = (int) $row['total'];
            $row['percentage'] = $total ? 100.0 * $row['total'] / $total : 0.0;
        }
        unset($row);

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * @param list<array{id:int|string,name:string,total:int|string}> $services
     * @param list<array{parentId:int|string,parentName:string,name:string,total:int|string}> $performed
     * @return list<array{id:int,name:string,total:int,subservices:list<array{name:string,total:int}>}>
     */
    public static function groupServices(array $services, array $performed): array
    {
        $rows = [];
        foreach ($services as $service) {
            $id = (int) $service['id'];
            $rows[$id] = ['id' => $id, 'name' => $service['name'], 'total' => (int) $service['total'], 'subservices' => []];
        }
        foreach ($performed as $subservice) {
            $id = (int) $subservice['parentId'];
            $rows[$id] ??= ['id' => $id, 'name' => $subservice['parentName'], 'total' => 0, 'subservices' => []];
            $rows[$id]['subservices'][] = ['name' => $subservice['name'], 'total' => (int) $subservice['total']];
        }
        uasort($rows, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']) ?: $a['id'] <=> $b['id']);

        return array_values($rows);
    }

    private function scope(
        QueryBuilder $qb,
        UnidadeInterface $unit,
        ?UsuarioInterface $user,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
    ): void {
        $qb->where('a.unidade = :unit')
            ->andWhere('a.status = :status')
            ->andWhere('a.dataChegada >= :start AND a.dataChegada < :end')
            ->setParameter('unit', $unit)
            ->setParameter('status', AtendimentoServiceInterface::ATENDIMENTO_ENCERRADO)
            ->setParameter('start', $start, Types::DATETIME_IMMUTABLE)
            ->setParameter('end', $end, Types::DATETIME_IMMUTABLE);

        if ($user !== null) {
            $qb->andWhere('a.usuario = :user')->setParameter('user', $user);
        }
    }
}
