<?php
declare(strict_types=1);

namespace AthNet\Usuaris\Domain;

enum Rol: string
{
    case Usuari = 'usuari';
    case Admin  = 'admin';

    /** A la BD hi pot haver 'admin' o 'administrador'. */
    public static function fromDb(string $valor): self
    {
        return in_array(strtolower(trim($valor)), ['admin', 'administrador'], true) ? self::Admin : self::Usuari;
    }
}
