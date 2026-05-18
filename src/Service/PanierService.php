<?php

namespace App\Service;

use App\Entity\Panier;
use App\Entity\LignePanier;
use App\Entity\User;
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

    // ➕ دالة الإضافة (أو الترفيع بـ 1)
    public function add(int $produitId): void {
        /** @var User $user */
        $user = $this->security->getUser();
        $produit = $this->produitRepo->find($produitId);

        if (!$user || !$produit) return;

        $panier = $user->getPanier();

        if (!$panier) {
            $panier = new Panier();
            $panier->setUser($user);
            $panier->setCreatedAt(new \DateTime());
            $this->em->persist($panier);
        }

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

    // ➖ دالة الإنقاص بـ 1 (التي كانت ناقصة وسكّنت الـ Error 🌟)
    public function minus(int $produitId): void {
        /** @var User $user */
        $user = $this->security->getUser();
        $produit = $this->produitRepo->find($produitId);

        if (!$user || !$produit) return;

        $panier = $user->getPanier();
        if (!$panier) return;

        $ligne = $this->ligneRepo->findOneBy([
            'panier' => $panier,
            'produit' => $produit
        ]);

        if ($ligne) {
            if ($ligne->getQuantite() > 1) {
                $ligne->setQuantite($ligne->getQuantite() - 1);
            } else {
                $this->em->remove($ligne); // لو الكمية 1 ونقصنا، يتفسخ السطر تماماً
            }
            $this->em->flush();
        }
    }

    public function getFullPanier(): ?Panier {
        /** @var User $user */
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
