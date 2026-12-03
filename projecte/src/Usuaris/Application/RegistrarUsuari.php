<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Application;

use AthNet\Usuaris\Domain\PasswordHasher;
use AthNet\Usuaris\Domain\RegistreInvalid;
use AthNet\Usuaris\Domain\Usuari;
use AthNet\Usuaris\Domain\UsuariRepository;

final class RegistrarUsuari
{
    private const MIN_PASSWORD = 8;

    public function __construct(
        private readonly UsuariRepository $usuaris,
        private readonly PasswordHasher $hasher,
    ) {
    }

    public function __invoke(
        string $nom,
        string $cognoms,
        string $username,
        string $email,
        string $password,
        string $passwordConfirm,
        string $dataNaixement,
        ?string $club,
    ): int {
        if (mb_strlen($password) < self::MIN_PASSWORD) {
            throw new RegistreInvalid('La contrasenya ha de tenir com a mínim ' . self::MIN_PASSWORD . ' caràcters.');
        }
        if ($password !== $passwordConfirm) {
            throw new RegistreInvalid('Les contrasenyes no coincideixen.');
        }
        $naixement = \DateTimeImmutable::createFromFormat('!Y-m-d', $dataNaixement);
        if ($naixement === false) {
            throw new RegistreInvalid('La data de naixement no és vàlida.');
        }
        if ($this->usuaris->existeixEmailOUsername(trim($email), trim($username))) {
            throw new RegistreInvalid("Ja existeix un compte amb aquest correu o nom d'usuari.");
        }

        $club = trim((string) $club);
        $idClub = $club !== '' ? $this->usuaris->idClubPerNom($club) : null;

        $usuari = Usuari::registrar(
            $nom,
            $cognoms,
            $username,
            $email,
            $this->hasher->hash($password),
            $naixement,
            $idClub,
        );

        return $this->usuaris->save($usuari);
    }
}
