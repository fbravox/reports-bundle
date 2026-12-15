<?php

declare(strict_types=1);

namespace Novosga\ReportsBundle\Event;

use Novosga\Entity\UnidadeInterface;
use Novosga\Entity\UsuarioInterface;
use Novosga\ReportsBundle\Service\ComparisonPeriod;

final class PreTriageComparison
{
    /** @var list<int>|null */
    public ?array $counts = null;

    public function __construct(
        public readonly UnidadeInterface $unit,
        public readonly ?UsuarioInterface $user,
        public readonly ComparisonPeriod $period,
    ) {
    }
}
