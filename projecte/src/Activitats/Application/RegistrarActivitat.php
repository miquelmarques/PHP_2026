<?php
declare(strict_types=1);

namespace AthNet\Activitats\Application;

use AthNet\Activitats\Domain\Activitat;
use AthNet\Activitats\Domain\ActivitatJaRegistrada;
use AthNet\Activitats\Domain\ActivitatRepository;
use AthNet\Activitats\Domain\Distancia;
use AthNet\Activitats\Domain\Durada;
use AthNet\Activitats\Domain\UsuariNoInscrit;
use AthNet\Competicions\Domain\CompeticioNoTrobada;
use AthNet\Competicions\Domain\CompeticioRepository;
use AthNet\Competicions\Domain\InscripcioRepository;
use AthNet\Shared\Domain\Clock;

final class RegistrarActivitat
{
    public function __construct(
        private readonly ActivitatRepository $activitats,
        private readonly CompeticioRepository $competicions,
        private readonly InscripcioRepository $inscripcions,
        private readonly Clock $clock,
    ) {
    }

    public function __invoke(
        int $idUsuari,
        int $idCompeticio,
        ?string $titol,
        int $hores,
        int $minuts,
        int $segons,
        string $distancia,
    ): int {
        $competicio = $this->competicions->find($idCompeticio) ?? throw new CompeticioNoTrobada();

        if (!$this->inscripcions->existeix($idUsuari, $idCompeticio)) {
            throw new UsuariNoInscrit();
        }
        if ($this->activitats->existeixPer($idUsuari, $idCompeticio)) {
            throw new ActivitatJaRegistrada();
        }

        $activitat = Activitat::registrar(
            $idUsuari,
            $competicio,
            $titol,
            Durada::fromHms($hores, $minuts, $segons),
            Distancia::fromString($distancia),
            $this->clock->now(),
        );

        return $this->activitats->save($activitat);
    }
}
