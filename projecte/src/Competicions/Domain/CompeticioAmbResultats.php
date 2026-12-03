<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

use AthNet\Shared\Domain\DomainError;

final class CompeticioAmbResultats extends DomainError
{
    public function __construct()
    {
        parent::__construct("No es pot eliminar la competició: ja té activitats registrades.");
    }
}
