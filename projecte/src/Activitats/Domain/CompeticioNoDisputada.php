<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

use AthNet\Shared\Domain\DomainError;

final class CompeticioNoDisputada extends DomainError
{
    public function __construct()
    {
        parent::__construct("Només pots registrar l'activitat d'una competició que ja s'ha disputat.");
    }
}
