<?php
declare(strict_types=1);

namespace AthNet\Activitats\Domain;

use AthNet\Competicions\Domain\Competicio;

/**
 * Una activitat és sempre el resultat d'un usuari en una competició.
 * El tipus i la data s'hereten de la competició; l'usuari aporta títol, temps i distància.
 */
final class Activitat
{
    private function __construct(
        private ?int $id,
        private int $idUsuari,
        private int $idCompeticio,
        private Titol $titol,
        private string $tipus,
        private \DateTimeImmutable $data,
        private Durada $durada,
        private Distancia $distancia,
    ) {
    }

    public static function registrar(
        int $idUsuari,
        Competicio $competicio,
        ?string $titol,
        Durada $durada,
        Distancia $distancia,
        \DateTimeImmutable $ara,
    ): self {
        if (!$competicio->jaSHaDisputat($ara)) {
            throw new CompeticioNoDisputada();
        }

        $tipus = $competicio->tipus()->value;

        return new self(
            null,
            $idUsuari,
            (int) $competicio->id(),
            Titol::fromInputOGenerat($titol, $competicio->data(), $tipus),
            $tipus,
            $competicio->data(),
            $durada,
            $distancia,
        );
    }

    public static function fromPersistence(
        int $id,
        int $idUsuari,
        int $idCompeticio,
        Titol $titol,
        string $tipus,
        \DateTimeImmutable $data,
        Durada $durada,
        Distancia $distancia,
    ): self {
        return new self($id, $idUsuari, $idCompeticio, $titol, $tipus, $data, $durada, $distancia);
    }

    /** La competició, el tipus i la data no es poden canviar. */
    public function modificar(Titol $titol, Durada $durada, Distancia $distancia): void
    {
        $this->titol = $titol;
        $this->durada = $durada;
        $this->distancia = $distancia;
    }

    public function pertanyA(int $idUsuari): bool
    {
        return $this->idUsuari === $idUsuari;
    }

    public function id(): ?int { return $this->id; }
    public function idUsuari(): int { return $this->idUsuari; }
    public function idCompeticio(): int { return $this->idCompeticio; }
    public function titol(): Titol { return $this->titol; }
    public function tipus(): string { return $this->tipus; }
    public function data(): \DateTimeImmutable { return $this->data; }
    public function durada(): Durada { return $this->durada; }
    public function distancia(): Distancia { return $this->distancia; }
}
