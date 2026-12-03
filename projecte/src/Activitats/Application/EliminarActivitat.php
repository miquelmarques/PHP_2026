<?php
declare(strict_types=1);

namespace AthNet\Activitats\Application;

use AthNet\Activitats\Domain\ActivitatNoTrobada;
use AthNet\Activitats\Domain\ActivitatRepository;

final class EliminarActivitat
{
    public function __construct(private readonly ActivitatRepository $activitats)
    {
    }

    public function __invoke(int $idActivitat, int $idUsuari): void
    {
        $activitat = $this->activitats->find($idActivitat);
        if ($activitat === null || !$activitat->pertanyA($idUsuari)) {
            throw new ActivitatNoTrobada();
        }
        $this->activitats->delete($idActivitat);
    }
}
