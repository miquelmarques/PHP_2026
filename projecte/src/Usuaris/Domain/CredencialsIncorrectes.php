<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Domain;

use AthNet\Shared\Domain\DomainError;

final class CredencialsIncorrectes extends DomainError
{
    public function __construct()
    {
        parent::__construct('Usuari o contrasenya incorrectes.');
    }
}
