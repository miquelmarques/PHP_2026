<?php
declare(strict_types=1);

namespace AthNet\Competicions\Application;

use AthNet\Competicions\Domain\CompeticioNoTrobada;
use AthNet\Competicions\Domain\CompeticioRepository;

final class ModificarCompeticio
{
    public function __construct(private readonly CompeticioRepository $competicions)
    {
    }

    public function __invoke(int $id, string $nom, string $data, ?string $ubicacio, ?string $distanciaKm, string $tipus): void
    {
        $competicio = $this->competicions->find($id) ?? throw new CompeticioNoTrobada();
        $competicio->modificar(
            $nom,
            CompeticioInput::data($data),
            $ubicacio,
            CompeticioInput::distancia($distanciaKm),
            CompeticioInput::tipus($tipus),
        );
        $this->competicions->save($competicio);
    }
}
