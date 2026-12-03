<?php
declare(strict_types=1);

namespace AthNet\Shared\Domain;

/** Port: el domini no crida time() directament, així es pot provar amb una data fixa. */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
