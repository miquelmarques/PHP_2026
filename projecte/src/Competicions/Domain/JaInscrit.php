<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

use AthNet\Shared\Domain\DomainError;

final class JaInscrit extends DomainError
{
    public function __construct()
    {
        parent::__construct("Ja estàs inscrit/a a aquesta prova.");
    }
}
