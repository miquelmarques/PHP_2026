<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

use AthNet\Shared\Domain\DomainError;

final class ActivitatJaRegistrada extends DomainError
{
    public function __construct()
    {
        parent::__construct("Ja has registrat una activitat per a aquesta competició.");
    }
}
