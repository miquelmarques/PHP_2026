<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

use AthNet\Shared\Domain\DomainError;

final class UsuariNoInscrit extends DomainError
{
    public function __construct()
    {
        parent::__construct("Només pots registrar activitats de competicions on estàs inscrit/a.");
    }
}
