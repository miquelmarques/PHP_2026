<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

use AthNet\Shared\Domain\DomainError;

final class InscripcioAmbResultat extends DomainError
{
    public function __construct()
    {
        parent::__construct("No pots cancel·lar la inscripció: ja hi tens una activitat registrada.");
    }
}
