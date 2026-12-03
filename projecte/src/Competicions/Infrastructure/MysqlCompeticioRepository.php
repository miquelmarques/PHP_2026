<?php
declare(strict_types=1);

namespace AthNet\Competicions\Infrastructure;

use AthNet\Competicions\Domain\Competicio;
use AthNet\Competicions\Domain\CompeticioRepository;
use AthNet\Competicions\Domain\TipusProva;

final class MysqlCompeticioRepository implements CompeticioRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function find(int $id): ?Competicio
    {
        $stmt = $this->pdo->prepare('SELECT * FROM competicio WHERE id_competicio = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return Competicio::fromPersistence(
            (int) $row['id_competicio'],
            $row['nom'],
            new \DateTimeImmutable($row['data']),
            $row['ubicacio'],
            $row['distancia_km'] !== null ? (float) $row['distancia_km'] : null,
            TipusProva::tryFrom($row['tipus']) ?? TipusProva::Ruta,
        );
    }

    public function save(Competicio $c): int
    {
        $params = [
            $c->nom(),
            $c->data()->format('Y-m-d H:i:s'),
            $c->ubicacio(),
            $c->distanciaKm(),
            $c->tipus()->value,
        ];

        if ($c->id() === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO competicio (nom, data, ubicacio, distancia_km, tipus) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute($params);
            return (int) $this->pdo->lastInsertId();
        }

        $stmt = $this->pdo->prepare(
            'UPDATE competicio SET nom = ?, data = ?, ubicacio = ?, distancia_km = ?, tipus = ? WHERE id_competicio = ?'
        );
        $stmt->execute([...$params, $c->id()]);
        return $c->id();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM competicio WHERE id_competicio = ?')->execute([$id]);
    }
}
