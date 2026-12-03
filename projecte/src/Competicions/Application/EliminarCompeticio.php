<?php
declare(strict_types=1);

namespace AthNet\Competicions\Application;

use AthNet\Activitats\Domain\ActivitatRepository;
use AthNet\Competicions\Domain\CompeticioAmbResultats;
use AthNet\Competicions\Domain\CompeticioNoTrobada;
use AthNet\Competicions\Domain\CompeticioRepository;

final class EliminarCompeticio
{
    public function __construct(
        private readonly CompeticioRepository $competicions,
        private readonly ActivitatRepository $activitats,
    ) {
    }

    public function __invoke(int $id): void
    {
        $this->competicions->find($id) ?? throw new CompeticioNoTrobada();
        if ($this->activitats->existeixPerCompeticio($id)) {
            throw new CompeticioAmbResultats();
        }
        $this->competicions->delete($id);
    }
}
