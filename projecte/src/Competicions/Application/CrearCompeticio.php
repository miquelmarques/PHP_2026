<?php
declare(strict_types=1);

namespace AthNet\Competicions\Application;

use AthNet\Competicions\Domain\Competicio;
use AthNet\Competicions\Domain\CompeticioRepository;

final class CrearCompeticio
{
    public function __construct(private readonly CompeticioRepository $competicions)
    {
    }

    public function __invoke(string $nom, string $data, ?string $ubicacio, ?string $distanciaKm, string $tipus): int
    {
        $competicio = Competicio::crear(
            $nom,
            CompeticioInput::data($data),
            $ubicacio,
            CompeticioInput::distancia($distanciaKm),
            CompeticioInput::tipus($tipus),
        );
        return $this->competicions->save($competicio);
    }
}
