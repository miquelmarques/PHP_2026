<?php
declare(strict_types=1);

namespace AthNet\Competicions\Application;

use AthNet\Activitats\Domain\ActivitatRepository;
use AthNet\Competicions\Domain\CompeticioNoTrobada;
use AthNet\Competicions\Domain\CompeticioRepository;
use AthNet\Competicions\Domain\InscripcioAmbResultat;
use AthNet\Competicions\Domain\InscripcioRepository;
use AthNet\Competicions\Domain\InscripcionsTancades;
use AthNet\Competicions\Domain\NoInscrit;
use AthNet\Shared\Domain\Clock;

final class CancelarInscripcio
{
    public function __construct(
        private readonly CompeticioRepository $competicions,
        private readonly InscripcioRepository $inscripcions,
        private readonly ActivitatRepository $activitats,
        private readonly Clock $clock,
    ) {
    }

    public function __invoke(int $idUsuari, int $idCompeticio): void
    {
        $competicio = $this->competicions->find($idCompeticio) ?? throw new CompeticioNoTrobada();

        if (!$this->inscripcions->existeix($idUsuari, $idCompeticio)) {
            throw new NoInscrit();
        }
        if ($this->activitats->existeixPer($idUsuari, $idCompeticio)) {
            throw new InscripcioAmbResultat();
        }
        if ($competicio->jaSHaDisputat($this->clock->now())) {
            throw new InscripcionsTancades();
        }
        $this->inscripcions->eliminar($idUsuari, $idCompeticio);
    }
}
