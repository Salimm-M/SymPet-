<?php

namespace App\Entity;

use App\Repository\PanierRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PanierRepository::class)]
class Panier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?float $total = null;
    #[ORM\OneToOne(inversedBy: 'panier')]
private ?User $user = null;

#[ORM\OneToMany(mappedBy: 'panier', targetEntity: LignePanier::class)]
private Collection $lignePaniers;
    public function getUser(): ?User
    {
        return $this->user;
    }
    public function getLignePaniers(): Collection
    {
        return $this->lignePaniers;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(?float $total): static
    {
        $this->total = $total;

        return $this;
    }
    public function __construct()
    {
        $this->lignePaniers = new ArrayCollection();
    }
}
