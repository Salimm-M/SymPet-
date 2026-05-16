<?php

namespace App\Controller;

use App\Service\PanierService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PanierController extends AbstractController
{
    // 🛒 1. عرض محتوى البانيي
    #[Route('/panier', name: 'app_panier_index')]
    public function index(PanierService $panierService): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        /** @var \App\Entity\Panier|null $panier */
        $panier = $panierService->getFullPanier();

        $totalGeneral = 0;
        if ($panier) {
            foreach ($panier->getLignePaniers() as $ligne) {
                $totalGeneral += $ligne->getProduit()->getPrix() * $ligne->getQuantite();
            }
        }

        return $this->render('panier/index.html.twig', [
            'panier' => $panier,
            'totalGeneral' => $totalGeneral,
        ]);
    }

    // ➕ 2. إضافة منتج للبانيي
    #[Route('/panier/add/{id}', name: 'cart_add')]
    public function add(int $id, PanierService $panierService): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        $panierService->add($id);

        // بعد الإضافة، نرجعوا المستخدم لنفس الباج اللي كان فيها (الـ Vitrine مثلاً)
        return $this->redirectToRoute('app_produit_vitrine');
    }

    // ❌ 3. حذف سطر (منتج) من البانيي
    #[Route('/panier/remove/{id}', name: 'cart_remove')]
    public function remove(int $id, PanierService $panierService): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        $panierService->remove($id);

        // بعد الحذف، نرجعوا لباج البانيي باش يرى التحديث
        return $this->redirectToRoute('app_panier_index');
    }
}
