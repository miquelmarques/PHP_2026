<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Infrastructure;

use AthNet\Usuaris\Domain\PasswordHasher;

final class PhpPasswordHasher implements PasswordHasher
{
    public function hash(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }

    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }
}
