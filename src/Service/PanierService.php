<?php

namespace App\Service;

use App\Entity\Panier;
use App\Entity\LignePanier;
use App\Entity\User; // 👈 تأكد إن السطر هذا موجود
use App\Repository\ProduitRepository;
use App\Repository\PanierRepository;
use App\Repository\LignePanierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class PanierService {
    private $em;
    private $produitRepo;
    private $panierRepo;
    private $ligneRepo;
    private $security;

    public function __construct(
        EntityManagerInterface $em,
        ProduitRepository $produitRepo,
        PanierRepository $panierRepo,
        LignePanierRepository $ligneRepo,
        Security $security
    ) {
        $this->em = $em;
        $this->produitRepo = $produitRepo;
        $this->panierRepo = $panierRepo;
        $this->ligneRepo = $ligneRepo;
        $this->security = $security;
    }

    public function add(int $produitId): void {
        /** @var User $user */ // 🌟 السطر السحري هذا يفهّم الـ VS Code ويطفي الأحمر!
        $user = $this->security->getUser();
        $produit = $this->produitRepo->find($produitId);

        if (!$user || !$produit) return;

        // 1. نثبتو في البانيي
        $panier = $user->getPanier();

        // إذا ما ثماش بانيي، نصنعو واحد "جديد" ونربطوه بالـ User
        if (!$panier) {
            $panier = new Panier();
            $panier->setUser($user);
            $panier->setCreatedAt(new \DateTime());
            $this->em->persist($panier);
        }

        // 2. نلوجو على السطر (LignePanier)
        $ligne = $this->ligneRepo->findOneBy([
            'panier' => $panier,
            'produit' => $produit
        ]);

        if ($ligne) {
            $ligne->setQuantite($ligne->getQuantite() + 1);
        } else {
            $ligne = new LignePanier();
            $ligne->setProduit($produit);
            $ligne->setQuantite(1);
            $ligne->setPanier($panier);
            $this->em->persist($ligne);
        }

        $this->em->flush();
    }

    public function getFullPanier(): ?Panier {
        /** @var User $user */ // 🌟 زدناها هوني زاد كاحتياط للـ IDE
        $user = $this->security->getUser();
        return $user ? $user->getPanier() : null;
    }

    public function remove(int $ligneId): void {
        $ligne = $this->ligneRepo->find($ligneId);
        if ($ligne) {
            $this->em->remove($ligne);
            $this->em->flush();
        }
    }
}
