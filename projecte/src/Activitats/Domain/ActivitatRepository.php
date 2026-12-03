<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

interface ActivitatRepository
{
    public function find(int $id): ?Activitat;

    /** Insereix o actualitza; retorna l'id. */
    public function save(Activitat $activitat): int;

    public function delete(int $id): void;

    public function existeixPer(int $idUsuari, int $idCompeticio): bool;

    public function existeixPerCompeticio(int $idCompeticio): bool;
}
