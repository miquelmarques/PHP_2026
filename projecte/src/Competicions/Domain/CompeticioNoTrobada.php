<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

use AthNet\Shared\Domain\DomainError;

final class CompeticioNoTrobada extends DomainError
{
    public function __construct()
    {
        parent::__construct("No s'ha trobat la competició.");
    }
}
