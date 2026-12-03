<?php
declare(strict_types=1);

namespace AthNet\Shared\Domain;

/**
 * Error de negoci. El missatge es pot mostrar directament a l'usuari.
 */
abstract class DomainError extends \DomainException
{
}
