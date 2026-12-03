<?php
declare(strict_types=1);

namespace AthNet\Competicions\Infrastructure;

use AthNet\Competicions\Domain\InscripcioRepository;

final class MysqlInscripcioRepository implements InscripcioRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function existeix(int $idUsuari, int $idCompeticio): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM inscripcio WHERE id_usuari = ? AND id_competicio = ?');
        $stmt->execute([$idUsuari, $idCompeticio]);
        return (bool) $stmt->fetchColumn();
    }

    public function afegir(int $idUsuari, int $idCompeticio): void
    {
        $this->pdo->prepare('INSERT INTO inscripcio (id_usuari, id_competicio) VALUES (?, ?)')
            ->execute([$idUsuari, $idCompeticio]);
    }

    public function eliminar(int $idUsuari, int $idCompeticio): void
    {
        $this->pdo->prepare('DELETE FROM inscripcio WHERE id_usuari = ? AND id_competicio = ?')
            ->execute([$idUsuari, $idCompeticio]);
    }
}
