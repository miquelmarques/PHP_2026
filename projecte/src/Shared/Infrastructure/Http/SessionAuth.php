<?php
declare(strict_types=1);

namespace AthNet\Shared\Infrastructure\Http;

use AthNet\Usuaris\Domain\UsuariRepository;

/**
 * Adaptador d'entrada: és l'únic lloc que toca $_SESSION.
 * Els casos d'ús reben l'id de l'usuari com a paràmetre, no llegeixen la sessió.
 */
final class SessionAuth
{
    private ?bool $isAdmin = null;

    public function __construct(private readonly UsuariRepository $usuaris)
    {
    }

    public function userId(): ?int
    {
        return isset($_SESSION['user']) ? (int) $_SESSION['user'] : null;
    }

    public function isLogged(): bool
    {
        return $this->userId() !== null;
    }

    /** Redirigeix a login si no hi ha sessió; retorna l'id de l'usuari. */
    public function requireLogin(): int
    {
        $id = $this->userId();
        if ($id === null || $this->usuaris->findById($id) === null) {
            redirect('login.php');
        }
        return $id;
    }

    public function requireAdmin(): int
    {
        $id = $this->requireLogin();
        if (!$this->isAdmin()) {
            redirect('index.php');
        }
        return $id;
    }

    public function isAdmin(): bool
    {
        if ($this->isAdmin === null) {
            $id = $this->userId();
            $usuari = $id !== null ? $this->usuaris->findById($id) : null;
            $this->isAdmin = $usuari !== null && $usuari->esAdmin();
        }
        return $this->isAdmin;
    }

    public function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = $userId;
        $this->isAdmin = null;
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
