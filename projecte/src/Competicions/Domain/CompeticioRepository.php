<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

interface CompeticioRepository
{
    public function find(int $id): ?Competicio;

    /** Insereix o actualitza; retorna l'id. */
    public function save(Competicio $competicio): int;

    public function delete(int $id): void;
}
