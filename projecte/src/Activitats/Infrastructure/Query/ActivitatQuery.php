<?php
declare(strict_types=1);

namespace AthNet\Activitats\Infrastructure\Query;

/** Costat de lectura d'activitats: resums, feed i llistats per a les vistes. */
final class ActivitatQuery
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array{km: float, total: int} */
    public function resumUsuari(int $idUsuari): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(distancia), 0) AS km, COUNT(*) AS total FROM activitat WHERE id_usuari = ?'
        );
        $stmt->execute([$idUsuari]);
        $row = $stmt->fetch();
        return ['km' => (float) $row['km'], 'total' => (int) $row['total']];
    }

    /** Millor ritme (durada / distància) de l'usuari. */
    public function marcaPersonal(int $idUsuari): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_activitat, tipus, durada, distancia, data
             FROM activitat
             WHERE id_usuari = ? AND distancia > 0
             ORDER BY durada / distancia ASC
             LIMIT 1'
        );
        $stmt->execute([$idUsuari]);
        return $stmt->fetch() ?: null;
    }

    /** Últimes activitats de l'usuari, amb el nom de la competició. */
    public function recentsUsuari(int $idUsuari, int $limit): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, c.nom AS competicio
             FROM activitat a
             JOIN competicio c ON c.id_competicio = a.id_competicio
             WHERE a.id_usuari = ?
             ORDER BY a.data DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $idUsuari, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Activitats de la resta d'usuaris (pàgina Xarxa). */
    public function feedAltres(int $idUsuari, int $limit): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id_activitat, a.titol, a.tipus, a.data, a.durada, a.distancia,
                    c.nom AS competicio, u.nom, u.cognoms, u.username
             FROM activitat a
             JOIN usuari u ON u.id_usuari = a.id_usuari
             JOIN competicio c ON c.id_competicio = a.id_competicio
             WHERE a.id_usuari <> ?
             ORDER BY a.data DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $idUsuari, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Últimes activitats de tothom (barra lateral de l'inici). */
    public function recentsGlobal(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id_activitat, a.tipus, a.data, a.durada, a.distancia, u.nom, u.cognoms, u.username
             FROM activitat a
             JOIN usuari u ON u.id_usuari = a.id_usuari
             ORDER BY a.data DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Activitat d'un usuari concret (per omplir el formulari d'edició). */
    public function detallDeUsuari(int $idActivitat, int $idUsuari): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, c.nom AS competicio
             FROM activitat a
             JOIN competicio c ON c.id_competicio = a.id_competicio
             WHERE a.id_activitat = ? AND a.id_usuari = ?'
        );
        $stmt->execute([$idActivitat, $idUsuari]);
        return $stmt->fetch() ?: null;
    }
}
