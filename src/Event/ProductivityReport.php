<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Event;

use DateTimeImmutable;
use Novosga\Entity\UnidadeInterface;
use Novosga\Entity\UsuarioInterface;

final class ProductivityReport
{
    /** @var list<array{login:string,nome:string,sobrenome:string,total:int|string}>|null */
    public ?array $pretriageRows = null;

    public function __construct(
        public readonly UnidadeInterface $unit,
        public readonly ?UsuarioInterface $user,
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end,
    ) {
    }
}
