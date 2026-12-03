<?php
declare(strict_types=1);

namespace AthNet\Shared\Infrastructure;

use AthNet\Shared\Domain\Clock;

final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
