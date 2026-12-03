<?php
declare(strict_types=1);

namespace AthNet\Activitats\Application;

use AthNet\Activitats\Domain\ActivitatNoTrobada;
use AthNet\Activitats\Domain\ActivitatRepository;
use AthNet\Activitats\Domain\Distancia;
use AthNet\Activitats\Domain\Durada;
use AthNet\Activitats\Domain\Titol;

final class ModificarActivitat
{
    public function __construct(private readonly ActivitatRepository $activitats)
    {
    }

    public function __invoke(
        int $idActivitat,
        int $idUsuari,
        string $titol,
        int $hores,
        int $minuts,
        int $segons,
        string $distancia,
    ): void {
        $activitat = $this->activitats->find($idActivitat);
        if ($activitat === null || !$activitat->pertanyA($idUsuari)) {
            throw new ActivitatNoTrobada();
        }

        $activitat->modificar(
            Titol::fromString($titol),
            Durada::fromHms($hores, $minuts, $segons),
            Distancia::fromString($distancia),
        );
        $this->activitats->save($activitat);
    }
}
