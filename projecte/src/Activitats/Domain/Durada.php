<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

/** Value object: temps de l'activitat en segons (sempre > 0). */
final class Durada
{
    private function __construct(private readonly int $segons)
    {
        if ($segons <= 0) {
            throw new ActivitatInvalida('El temps ha de ser més gran que 0.');
        }
    }

    public static function fromSegons(int $segons): self
    {
        return new self($segons);
    }

    public static function fromHms(int $hores, int $minuts, int $segons): self
    {
        if ($hores < 0 || $minuts < 0 || $minuts > 59 || $segons < 0 || $segons > 59) {
            throw new ActivitatInvalida('El temps no és vàlid (minuts i segons entre 0 i 59).');
        }
        return new self($hores * 3600 + $minuts * 60 + $segons);
    }

    public function segons(): int
    {
        return $this->segons;
    }
}
