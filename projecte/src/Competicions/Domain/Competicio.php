<?php
declare(strict_types=1);

namespace AthNet\Competicions\Domain;

final class Competicio
{
    private function __construct(
        private ?int $id,
        private string $nom,
        private \DateTimeImmutable $data,
        private ?string $ubicacio,
        private ?float $distanciaKm,
        private TipusProva $tipus,
    ) {
    }

    public static function crear(
        string $nom,
        \DateTimeImmutable $data,
        ?string $ubicacio,
        ?float $distanciaKm,
        TipusProva $tipus,
    ): self {
        $c = new self(null, '', $data, null, null, $tipus);
        $c->modificar($nom, $data, $ubicacio, $distanciaKm, $tipus);
        return $c;
    }

    public static function fromPersistence(
        int $id,
        string $nom,
        \DateTimeImmutable $data,
        ?string $ubicacio,
        ?float $distanciaKm,
        TipusProva $tipus,
    ): self {
        return new self($id, $nom, $data, $ubicacio, $distanciaKm, $tipus);
    }

    public function modificar(
        string $nom,
        \DateTimeImmutable $data,
        ?string $ubicacio,
        ?float $distanciaKm,
        TipusProva $tipus,
    ): void {
        $nom = trim($nom);
        $ubicacio = $ubicacio !== null ? trim($ubicacio) : null;

        if ($nom === '' || mb_strlen($nom) > 150) {
            throw new CompeticioInvalida('El nom és obligatori (màxim 150 caràcters).');
        }
        if ($ubicacio !== null && mb_strlen($ubicacio) > 150) {
            throw new CompeticioInvalida("La ubicació pot tenir com a màxim 150 caràcters.");
        }
        if ($distanciaKm !== null && $distanciaKm < 0) {
            throw new CompeticioInvalida('La distància no pot ser negativa.');
        }

        $this->nom = $nom;
        $this->data = $data;
        $this->ubicacio = $ubicacio === '' ? null : $ubicacio;
        $this->distanciaKm = $distanciaKm;
        $this->tipus = $tipus;
    }

    public function jaSHaDisputat(\DateTimeImmutable $ara): bool
    {
        return $this->data <= $ara;
    }

    public function admetInscripcions(\DateTimeImmutable $ara): bool
    {
        return !$this->jaSHaDisputat($ara);
    }

    public function id(): ?int { return $this->id; }
    public function nom(): string { return $this->nom; }
    public function data(): \DateTimeImmutable { return $this->data; }
    public function ubicacio(): ?string { return $this->ubicacio; }
    public function distanciaKm(): ?float { return $this->distanciaKm; }
    public function tipus(): TipusProva { return $this->tipus; }
}
