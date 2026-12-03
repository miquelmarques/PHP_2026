<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

use AthNet\Shared\Domain\DomainError;

final class NoInscrit extends DomainError
{
    public function __construct()
    {
        parent::__construct("No estàs inscrit/a a aquesta prova.");
    }
}
