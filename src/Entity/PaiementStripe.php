<?php

namespace App\Entity;

use App\Repository\PaiementStripeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaiementStripeRepository::class)]
class PaiementStripe extends Paiement
{


    #[ORM\Column(length: 255)]
    private ?string $stripeld = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $customerld = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $token = null;

    

    public function getStripeld(): ?string
    {
        return $this->stripeld;
    }

    public function setStripeld(string $stripeld): static
    {
        $this->stripeld = $stripeld;

        return $this;
    }

    public function getCustomerld(): ?string
    {
        return $this->customerld;
    }

    public function setCustomerld(?string $customerld): static
    {
        $this->customerld = $customerld;

        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(?string $token): static
    {
        $this->token = $token;

        return $this;
    }
}
