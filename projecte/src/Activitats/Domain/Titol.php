<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

/** Value object: títol de l'activitat (màxim 25 caràcters). Si no se'n dona cap, es genera. */
final class Titol
{
    public const MAX = 25;

    private function __construct(private readonly string $valor)
    {
        if ($valor === '' || mb_strlen($valor) > self::MAX) {
            throw new ActivitatInvalida('El títol ha de tenir entre 1 i ' . self::MAX . ' caràcters.');
        }
    }

    public static function fromString(string $valor): self
    {
        return new self(trim($valor));
    }

    /** Títol escrit per l'usuari o, si és buit, "Morning Ruta", "Evening Trail"... */
    public static function fromInputOGenerat(?string $input, \DateTimeImmutable $data, string $tipus): self
    {
        $input = trim((string) $input);
        if ($input !== '') {
            return new self($input);
        }

        $hora = (int) $data->format('H');
        $moment = match (true) {
            $hora >= 6 && $hora < 12  => 'Morning',
            $hora >= 12 && $hora < 14 => 'Lunch',
            $hora >= 14 && $hora < 19 => 'Afternoon',
            $hora >= 19 && $hora < 21 => 'Evening',
            default                   => 'Night',
        };
        return new self(mb_substr("$moment $tipus", 0, self::MAX));
    }

    public function valor(): string
    {
        return $this->valor;
    }
}
