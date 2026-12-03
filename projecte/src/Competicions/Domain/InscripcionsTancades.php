<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

use AthNet\Shared\Domain\DomainError;

final class InscripcionsTancades extends DomainError
{
    public function __construct()
    {
        parent::__construct("Aquesta prova ja s'ha disputat: les inscripcions estan tancades.");
    }
}
