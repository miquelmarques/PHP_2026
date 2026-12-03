<?php
declare(strict_types=1);

namespace AthNet\Competicions\Application;

use AthNet\Competicions\Domain\CompeticioInvalida;
use AthNet\Competicions\Domain\TipusProva;

/** Converteix els valors del formulari (strings) en tipus del domini. */
final class CompeticioInput
{
    public static function data(string $valor): \DateTimeImmutable
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', trim($valor));
        if ($dt === false) {
            throw new CompeticioInvalida('La data no és vàlida.');
        }
        return $dt;
    }

    public static function tipus(string $valor): TipusProva
    {
        return TipusProva::tryFrom($valor) ?? throw new CompeticioInvalida('El tipus de prova no és vàlid.');
    }

    public static function distancia(?string $valor): ?float
    {
        $valor = str_replace(',', '.', trim((string) $valor));
        if ($valor === '') {
            return null;
        }
        if (!is_numeric($valor)) {
            throw new CompeticioInvalida('La distància no és vàlida.');
        }
        return round((float) $valor, 2);
    }
}
