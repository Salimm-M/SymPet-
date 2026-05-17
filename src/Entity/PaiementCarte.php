<?php

namespace App\Entity;

use App\Repository\PaiementCarteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaiementCarteRepository::class)]
class PaiementCarte extends Paiement
{


    #[ORM\Column(length: 255)]
    private ?string $numeroCarte = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $titulaire = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $dateExpiration = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cvv = null;

    

    public function getNumeroCarte(): ?string
    {
        return $this->numeroCarte;
    }

    public function setNumeroCarte(string $numeroCarte): static
    {
        $this->numeroCarte = $numeroCarte;

        return $this;
    }

    public function getTitulaire(): ?string
    {
        return $this->titulaire;
    }

    public function setTitulaire(?string $titulaire): static
    {
        $this->titulaire = $titulaire;

        return $this;
    }

    public function getDateExpiration(): ?string
    {
        return $this->dateExpiration;
    }

    public function setDateExpiration(?string $dateExpiration): static
    {
        $this->dateExpiration = $dateExpiration;

        return $this;
    }

    public function getCvv(): ?string
    {
        return $this->cvv;
    }

    public function setCvv(?string $cvv): static
    {
        $this->cvv = $cvv;

        return $this;
    }
}
