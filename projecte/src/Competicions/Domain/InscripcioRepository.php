<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

interface InscripcioRepository
{
    public function existeix(int $idUsuari, int $idCompeticio): bool;

    public function afegir(int $idUsuari, int $idCompeticio): void;

    public function eliminar(int $idUsuari, int $idCompeticio): void;
}
