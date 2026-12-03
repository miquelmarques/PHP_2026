<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Domain;

final class Usuari
{
    private function __construct(
        private ?int $id,
        private string $nom,
        private string $cognoms,
        private string $username,
        private string $email,
        private string $passwordHash,
        private \DateTimeImmutable $dataNaixement,
        private Rol $rol,
        private ?int $idClub,
    ) {
    }

    public static function registrar(
        string $nom,
        string $cognoms,
        string $username,
        string $email,
        string $passwordHash,
        \DateTimeImmutable $dataNaixement,
        ?int $idClub,
    ): self {
        $nom = trim($nom);
        $cognoms = trim($cognoms);
        $username = trim($username);
        $email = trim($email);

        if ($nom === '' || mb_strlen($nom) > 50) {
            throw new RegistreInvalid('El nom és obligatori (màxim 50 caràcters).');
        }
        if ($cognoms === '' || mb_strlen($cognoms) > 100) {
            throw new RegistreInvalid('Els cognoms són obligatoris (màxim 100 caràcters).');
        }
        if ($username === '' || mb_strlen($username) > 50) {
            throw new RegistreInvalid("El nom d'usuari és obligatori (màxim 50 caràcters).");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            throw new RegistreInvalid('El correu electrònic no és vàlid.');
        }

        return new self(null, $nom, $cognoms, $username, $email, $passwordHash, $dataNaixement, Rol::Usuari, $idClub);
    }

    public static function fromPersistence(
        int $id,
        string $nom,
        string $cognoms,
        string $username,
        string $email,
        string $passwordHash,
        \DateTimeImmutable $dataNaixement,
        Rol $rol,
        ?int $idClub,
    ): self {
        return new self($id, $nom, $cognoms, $username, $email, $passwordHash, $dataNaixement, $rol, $idClub);
    }

    public function esAdmin(): bool
    {
        return $this->rol === Rol::Admin;
    }

    public function id(): ?int { return $this->id; }
    public function nom(): string { return $this->nom; }
    public function cognoms(): string { return $this->cognoms; }
    public function username(): string { return $this->username; }
    public function email(): string { return $this->email; }
    public function passwordHash(): string { return $this->passwordHash; }
    public function dataNaixement(): \DateTimeImmutable { return $this->dataNaixement; }
    public function rol(): Rol { return $this->rol; }
    public function idClub(): ?int { return $this->idClub; }
}
