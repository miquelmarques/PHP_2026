<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Infrastructure\Query;

/**
 * Costat de lectura: SQL directe que retorna arrays per a les vistes.
 * No passa per les entitats perquè no hi ha cap regla de negoci a aplicar.
 */
final class UsuariQuery
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** Dades del perfil (equivalent a l'antic get_UserInfo). */
    public function perfil(int $idUsuari): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id_usuari, u.nom, u.cognoms, u.username, u.email, u.data_naixement,
                    u.rol, u.data_registre, c.nom AS nom_club
             FROM usuari u
             LEFT JOIN club c ON c.id_club = u.id_club
             WHERE u.id_usuari = ?'
        );
        $stmt->execute([$idUsuari]);
        return $stmt->fetch() ?: null;
    }
}
