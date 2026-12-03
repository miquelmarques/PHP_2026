<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

use AthNet\Shared\Domain\DomainError;

final class ActivitatNoTrobada extends DomainError
{
    public function __construct()
    {
        parent::__construct("No s'ha trobat l'activitat.");
    }
}
