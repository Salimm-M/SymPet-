<?php

namespace App\Controller;

use App\Service\PanierService;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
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

    // ➕ 2. إضافة منتج للبانيي (مع التثبت من الـ Stock 🔒)
    #[Route('/panier/add/{id}', name: 'cart_add')]
    public function add(int $id, PanierService $panierService, ProduitRepository $produitRepository): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        // 🔍 التثبت من المخزون المتوفر في قاعدة البيانات أولاً
        $produit = $produitRepository->find($id);
        if ($produit && $produit->getStock() <= 0) {
            $this->addFlash('danger', 'Désolé, ce produit est en rupture de stock ! 😿');
            return $this->redirectToRoute('app_produit_vitrine');
        }

        $panierService->add($id);

        return $this->redirectToRoute('app_produit_vitrine');
    }

    // ❌ 3. حذف سطر (منتج) كاملاً من البانيي
    #[Route('/panier/remove/{id}', name: 'cart_remove')]
    public function remove(int $id, PanierService $panierService): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        $panierService->remove($id);

        return $this->redirectToRoute('app_panier_index');
    }

    // ➕ 4. زيادة الكمية بـ 1 (مع قفل الأمان لعدم تجاوز الـ Stock 🔒)
    #[Route('/panier/increment/{id}', name: 'cart_increment')]
    public function increment(int $id, PanierService $panierService, ProduitRepository $produitRepository): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        // 🔍 قراءة السلة الحالية لمعرفة الكمية اللّي حطها العميل توة
        $panier = $panierService->getFullPanier();
        $produit = $produitRepository->find($id);

        if ($panier && $produit) {
            foreach ($panier->getLignePaniers() as $ligne) {
                if ($ligne->getProduit()->getId() === $id) {
                    // ⛔ إذا الكمية الحالية وصلت للـ Stock المتوفر -> يمنعه بالوقت!
                    if ($ligne->getQuantite() >= $produit->getStock()) {
                        $this->addFlash('danger', 'Impossible de dépasser le stock disponible (' . $produit->getStock() . ' articles) ! 🐾');
                        return $this->redirectToRoute('app_panier_index');
                    }
                }
            }
        }

        $panierService->add($id);
        return $this->redirectToRoute('app_panier_index');
    }

    // ➖ 5. إنقاص الكمية بـ 1 من داخل صفحة البانيي
    #[Route('/panier/decrement/{id}', name: 'cart_decrement')]
    public function decrement(int $id, PanierService $panierService): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        $panierService->minus($id);
        return $this->redirectToRoute('app_panier_index');
    }

    // 🗑️ 6. تفريغ السلة + الإنقاص التلقائي للمخزون عند تأكيد الدفع والطلب 📉💥
    #[Route('/panier/clear', name: 'cart_clear')]
    public function clear(PanierService $panierService, EntityManagerInterface $em): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        $panier = $panierService->getFullPanier();

        if ($panier) {
            // 📉 السر هنا: يدور على المنتوجات اللّي في السلة وينقص الـ Stock امتاعها في الـ Database بالحق!
            foreach ($panier->getLignePaniers() as $ligne) {
                $produit = $ligne->getProduit();
                $quantiteAchetee = $ligne->getQuantite();

                if ($produit) {
                    // حساب المخزون الجديد بعد الإنقاص
                    $nouveauStock = $produit->getStock() - $quantiteAchetee;
                    // قفل أمان للتأكد إنو المخزون ما يوليش سالب تحت الصفر
                    $produit->setStock(max(0, $nouveauStock));
                }

                // مسح السطر من السلة عبر السيرفيس امتاعك كالعادة
                $panierService->remove($ligne->getId());
            }

            // 🚀 حفظ التغييرات وإنقاص الـ Stock رسمياً في قاعدة البيانات (MySQL)
            $em->flush();

            $this->addFlash('success', 'Votre commande a été validée et le stock a été mis à jour ! 🐾');
        }

        return $this->redirectToRoute('app_panier_index');
    }
}
