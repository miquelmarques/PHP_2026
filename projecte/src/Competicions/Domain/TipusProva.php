<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

enum TipusProva: string
{
    case Ruta  = 'Ruta';
    case Pista = 'Pista';
    case Cros  = 'Cros';
    case Trail = 'Trail';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cros => 'Cros (XC)',
            default    => $this->value,
        };
    }

    /** @return array<string,string> valor => etiqueta, per als <select> */
    public static function opcions(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->etiqueta();
        }
        return $out;
    }
}
