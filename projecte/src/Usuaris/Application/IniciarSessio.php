<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Application;

use AthNet\Usuaris\Domain\CredencialsIncorrectes;
use AthNet\Usuaris\Domain\PasswordHasher;
use AthNet\Usuaris\Domain\UsuariRepository;

final class IniciarSessio
{
    public function __construct(
        private readonly UsuariRepository $usuaris,
        private readonly PasswordHasher $hasher,
    ) {
    }

    /** Retorna l'id de l'usuari autenticat. La sessió la gestiona la capa web. */
    public function __invoke(string $email, string $password): int
    {
        $usuari = $this->usuaris->findByEmail(trim($email));
        if ($usuari === null || !$this->hasher->verify($password, $usuari->passwordHash())) {
            throw new CredencialsIncorrectes();
        }
        return (int) $usuari->id();
    }
}
