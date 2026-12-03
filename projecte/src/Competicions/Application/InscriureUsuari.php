<?php
declare(strict_types=1);

namespace AthNet\Competicions\Application;

use AthNet\Competicions\Domain\CompeticioNoTrobada;
use AthNet\Competicions\Domain\CompeticioRepository;
use AthNet\Competicions\Domain\InscripcioRepository;
use AthNet\Competicions\Domain\InscripcionsTancades;
use AthNet\Competicions\Domain\JaInscrit;
use AthNet\Shared\Domain\Clock;

final class InscriureUsuari
{
    public function __construct(
        private readonly CompeticioRepository $competicions,
        private readonly InscripcioRepository $inscripcions,
        private readonly Clock $clock,
    ) {
    }

    public function __invoke(int $idUsuari, int $idCompeticio): void
    {
        $competicio = $this->competicions->find($idCompeticio) ?? throw new CompeticioNoTrobada();

        if (!$competicio->admetInscripcions($this->clock->now())) {
            throw new InscripcionsTancades();
        }
        if ($this->inscripcions->existeix($idUsuari, $idCompeticio)) {
            throw new JaInscrit();
        }
        $this->inscripcions->afegir($idUsuari, $idCompeticio);
    }
}
