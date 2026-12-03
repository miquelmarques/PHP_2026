<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Infrastructure;

use AthNet\Usuaris\Domain\Rol;
use AthNet\Usuaris\Domain\Usuari;
use AthNet\Usuaris\Domain\UsuariRepository;

final class MysqlUsuariRepository implements UsuariRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function findById(int $id): ?Usuari
    {
        $stmt = $this->pdo->prepare('SELECT * FROM usuari WHERE id_usuari = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?Usuari
    {
        $stmt = $this->pdo->prepare('SELECT * FROM usuari WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function existeixEmailOUsername(string $email, string $username): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM usuari WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([$email, $username]);
        return (bool) $stmt->fetchColumn();
    }

    public function save(Usuari $usuari): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuari (nom, cognoms, username, email, password, data_naixement, rol, id_club)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $usuari->nom(),
            $usuari->cognoms(),
            $usuari->username(),
            $usuari->email(),
            $usuari->passwordHash(),
            $usuari->dataNaixement()->format('Y-m-d'),
            $usuari->rol()->value,
            $usuari->idClub(),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function idClubPerNom(string $nom): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id_club FROM club WHERE nom = ?');
        $stmt->execute([$nom]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    private function hydrate(array $row): Usuari
    {
        return Usuari::fromPersistence(
            (int) $row['id_usuari'],
            $row['nom'],
            $row['cognoms'],
            $row['username'],
            $row['email'],
            $row['password'],
            new \DateTimeImmutable($row['data_naixement']),
            Rol::fromDb($row['rol']),
            $row['id_club'] !== null ? (int) $row['id_club'] : null,
        );
    }
}
