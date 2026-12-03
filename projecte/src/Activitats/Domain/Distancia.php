<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

/** Value object: distància en km, amb 2 decimals (DECIMAL(8,2)). */
final class Distancia
{
    private const MAX_KM = 999999.99;

    private function __construct(private readonly float $km)
    {
        if ($km <= 0 || $km > self::MAX_KM) {
            throw new ActivitatInvalida('La distància ha de ser un número més gran que 0.');
        }
    }

    /** Accepta "10.5" o "10,5". */
    public static function fromString(string $valor): self
    {
        $valor = str_replace(',', '.', trim($valor));
        if (!is_numeric($valor)) {
            throw new ActivitatInvalida('La distància ha de ser un número més gran que 0.');
        }
        return new self(round((float) $valor, 2));
    }

    public static function fromKm(float $km): self
    {
        return new self(round($km, 2));
    }

    public function km(): float
    {
        return $this->km;
    }
}
