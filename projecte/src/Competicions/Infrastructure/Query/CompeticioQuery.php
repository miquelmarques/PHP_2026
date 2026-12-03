<?php
declare(strict_types=1);

namespace AthNet\Competicions\Infrastructure\Query;

/** Costat de lectura de competicions: llistats per a les vistes. */
final class CompeticioQuery
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** Properes proves (encara no disputades). */
    public function properes(int $limit): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM competicio WHERE data >= NOW() ORDER BY data LIMIT ?');
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Calendari d'un any agrupat per mes, amb una sola consulta.
     * @return array<int, list<array>> mes (1-12) => competicions
     */
    public function calendariPerAny(int $any, ?string $tipus): array
    {
        $sql = 'SELECT *, DAY(data) AS dia, MONTH(data) AS mes, DATE_FORMAT(data, \'%H:%i\') AS hora
                FROM competicio WHERE YEAR(data) = ?';
        $params = [$any];
        if ($tipus !== null) {
            $sql .= ' AND tipus = ?';
            $params[] = $tipus;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY data');
        $stmt->execute($params);

        $perMes = [];
        foreach ($stmt->fetchAll() as $row) {
            $perMes[(int) $row['mes']][] = $row;
        }
        return $perMes;
    }

    /** Totes les competicions, per al panell d'administració. */
    public function totes(): array
    {
        return $this->pdo->query(
            "SELECT *, DATE_FORMAT(data, '%d/%m/%Y') AS data_fmt, DATE_FORMAT(data, '%H:%i') AS hora,
                    DATE_FORMAT(data, '%Y-%m-%dT%H:%i') AS data_input
             FROM competicio ORDER BY data"
        )->fetchAll();
    }

    public function detall(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT *, DAY(data) AS dia, MONTH(data) AS month, DATE_FORMAT(data, '%H:%i') AS hora
             FROM competicio WHERE id_competicio = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<int> */
    public function idsInscritesPerUsuari(int $idUsuari): array
    {
        $stmt = $this->pdo->prepare('SELECT id_competicio FROM inscripcio WHERE id_usuari = ?');
        $stmt->execute([$idUsuari]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Competicions on està inscrit l'usuari (barra lateral del calendari). */
    public function inscripcionsUsuari(int $idUsuari, int $limit): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.*, DAY(c.data) AS dia, MONTH(c.data) AS month
             FROM competicio c
             JOIN inscripcio i ON i.id_competicio = c.id_competicio
             WHERE i.id_usuari = ?
             ORDER BY c.data
             LIMIT ?'
        );
        $stmt->bindValue(1, $idUsuari, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Competicions on l'usuari pot registrar l'activitat:
     * hi està inscrit, ja s'han disputat i encara no hi té cap activitat.
     */
    public function pendentsDeResultat(int $idUsuari): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, DATE_FORMAT(c.data, '%d/%m/%Y') AS data_fmt
             FROM competicio c
             JOIN inscripcio i ON i.id_competicio = c.id_competicio AND i.id_usuari = ?
             LEFT JOIN activitat a ON a.id_competicio = c.id_competicio AND a.id_usuari = i.id_usuari
             WHERE c.data <= NOW() AND a.id_activitat IS NULL
             ORDER BY c.data DESC"
        );
        $stmt->execute([$idUsuari]);
        return $stmt->fetchAll();
    }
}
