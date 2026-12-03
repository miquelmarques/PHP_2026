<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Domain;

/** Port de sortida: el domini defineix què necessita; MySQL ho implementa. */
interface UsuariRepository
{
    public function findById(int $id): ?Usuari;

    public function findByEmail(string $email): ?Usuari;

    public function existeixEmailOUsername(string $email, string $username): bool;

    /** Insereix l'usuari i retorna el seu id. */
    public function save(Usuari $usuari): int;

    public function idClubPerNom(string $nom): ?int;
}
