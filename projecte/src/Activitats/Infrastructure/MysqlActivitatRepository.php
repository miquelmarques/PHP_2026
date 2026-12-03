<?php
declare(strict_types=1);

namespace AthNet\Activitats\Infrastructure;

use AthNet\Activitats\Domain\Activitat;
use AthNet\Activitats\Domain\ActivitatRepository;
use AthNet\Activitats\Domain\Distancia;
use AthNet\Activitats\Domain\Durada;
use AthNet\Activitats\Domain\Titol;

final class MysqlActivitatRepository implements ActivitatRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function find(int $id): ?Activitat
    {
        $stmt = $this->pdo->prepare('SELECT * FROM activitat WHERE id_activitat = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return Activitat::fromPersistence(
            (int) $row['id_activitat'],
            (int) $row['id_usuari'],
            (int) $row['id_competicio'],
            Titol::fromString($row['titol']),
            $row['tipus'],
            new \DateTimeImmutable($row['data']),
            Durada::fromSegons((int) $row['durada']),
            Distancia::fromKm((float) $row['distancia']),
        );
    }

    public function save(Activitat $a): int
    {
        if ($a->id() === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO activitat (id_usuari, id_competicio, titol, tipus, data, durada, distancia)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $a->idUsuari(),
                $a->idCompeticio(),
                $a->titol()->valor(),
                $a->tipus(),
                $a->data()->format('Y-m-d H:i:s'),
                $a->durada()->segons(),
                $a->distancia()->km(),
            ]);
            return (int) $this->pdo->lastInsertId();
        }

        $stmt = $this->pdo->prepare(
            'UPDATE activitat SET titol = ?, durada = ?, distancia = ? WHERE id_activitat = ?'
        );
        $stmt->execute([$a->titol()->valor(), $a->durada()->segons(), $a->distancia()->km(), $a->id()]);
        return $a->id();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM activitat WHERE id_activitat = ?')->execute([$id]);
    }

    public function existeixPer(int $idUsuari, int $idCompeticio): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM activitat WHERE id_usuari = ? AND id_competicio = ?');
        $stmt->execute([$idUsuari, $idCompeticio]);
        return (bool) $stmt->fetchColumn();
    }

    public function existeixPerCompeticio(int $idCompeticio): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM activitat WHERE id_competicio = ? LIMIT 1');
        $stmt->execute([$idCompeticio]);
        return (bool) $stmt->fetchColumn();
    }
}
