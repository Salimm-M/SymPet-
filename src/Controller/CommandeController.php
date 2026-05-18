<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Service\PanierService;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

class CommandeController extends AbstractController
{
    // 🚀 دالة تحويل البانيي إلى طلب رسمي (Passage de commande)
    #[Route('/commande/valider', name: 'app_commande_valider')]
    public function valider(PanierService $panierService, EntityManagerInterface $em): Response
    {
        // 1. التأكد من تسجيل الدخول
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        // 2. جلب البانيي الحالي للمستخدم
        $panier = $panierService->getFullPanier();

        // إذا البانيي فارغ، نرجعوه للـ Vitrine
        if (!$panier || count($panier->getLignePaniers()) === 0) {
            return $this->redirectToRoute('app_produit_vitrine');
        }

        // 3. حساب المجموع العام للطلب
        $totalGeneral = 0;
        foreach ($panier->getLignePaniers() as $ligne) {
            $totalGeneral += $ligne->getProduit()->getPrix() * $ligne->getQuantite();
        }

        // 4. صنع كائن الطلب الجديد (Commande)
        $commande = new Commande();

        // 👤 ربط المستخدم (طريقة مرنة ومباشرة تمنع الخطأ الأحمر)
        if (method_exists($commande, 'setUser')) {
            $commande->setUser($this->getUser());
        } elseif (method_exists($commande, 'setClient')) {
            $commande->setClient($this->getUser());
        }

        $commande->setDate(new \DateTime()); // 👈 تاريخ اليوم والشهر الحاليين

        $commande->setTotal($totalGeneral);

        // 🚦 ربط حالة الطلب
        if (method_exists($commande, 'setStatut')) {
            $commande->setStatut('En attente');
        } elseif (method_exists($commande, 'setStatus')) {
            $commande->setStatus('En attente');
        } elseif (method_exists($commande, 'setEtat')) {
            $commande->setEtat('En attente');
        }

        $em->persist($commande);

        // 5. نقل السلع من خطوط البانيي إلى خطوط الطلب (LigneCommande)
        foreach ($panier->getLignePaniers() as $lignePanier) {
            $ligneCommande = new LigneCommande();

            // 🔗 ربط الـ Commande بالـ LigneCommande
            if (method_exists($ligneCommande, 'setCommande')) {
                $ligneCommande->setCommande($commande);
            } elseif (method_exists($ligneCommande, 'setCommandeAssoc')) {
                $ligneCommande->setCommandeAssoc($commande);
            }

            // 📦 ربط الـ Produit بالـ LigneCommande
            if (method_exists($ligneCommande, 'setProduit')) {
                $ligneCommande->setProduit($lignePanier->getProduit());
            } elseif (method_exists($ligneCommande, 'setProduitAssoc')) {
                $ligneCommande->setProduitAssoc($lignePanier->getProduit());
            }

            $ligneCommande->setQuantite($lignePanier->getQuantite());

            // 💰 ربط سعر القطعة عند الشراء
            if (method_exists($ligneCommande, 'setPrixUnit')) {
                $ligneCommande->setPrixUnit($lignePanier->getProduit()->getPrix());
            } elseif (method_exists($ligneCommande, 'setPrixUnitaire')) {
                $ligneCommande->setPrixUnitaire($lignePanier->getProduit()->getPrix());
            } elseif (method_exists($ligneCommande, 'setPrix')) {
                $ligneCommande->setPrix($lignePanier->getProduit()->getPrix());
            }

            $em->persist($ligneCommande);

            // 📉 تحديث الـ Stock العام للمنتج
            $produit = $lignePanier->getProduit();
            if ($produit->getStock() >= $lignePanier->getQuantite()) {
                $produit->setStock($produit->getStock() - $lignePanier->getQuantite());
            }

            // 🧹 تفسيخ سطر البانيي الحالي بعد تحويله لطلب رسمي
            $em->remove($lignePanier);
        }

        // 6. حفظ التغييرات الكل في الـ Database فرد ضربة
        $em->flush();

        // ✅ التوجيه لصفحة اختيار طريقة الدفع
        return $this->redirectToRoute('app_commande_choix_paiement', ['id' => $commande->getId()]);
    }

    // 🎉 صفحة نجاح العملية وإرسال الإيميل الحقيقي تلقائياً
    #[Route('/commande/success/{id}', name: 'app_commande_success')]
    public function success(Commande $commande, MailerInterface $mailer): Response
    {
        /** @var \App\Entity\User|null $currentUser */
        $currentUser = $this->getUser();
        $userId = $currentUser ? $currentUser->getId() : null;

        // جلب الـ User المرتبط بالطلب ديناميكياً
        $orderUser = null;
        if (method_exists($commande, 'getUser') && $commande->getUser()) {
            $orderUser = $commande->getUser();
        } elseif (method_exists($commande, 'getClient') && $commande->getClient()) {
            $orderUser = $commande->getClient();
        }

        // 🛡️ حماية الأمن والتأكد من صاحب الطلب
        if ($orderUser && $userId && $orderUser->getId() !== $userId) {
            throw $this->createAccessDeniedException();
        }

        // 🔥 كود إرسال إيميل التأكيد الرسمي باستعمال Gmail الـ Binome 🔥
        try {
            $email = (new TemplatedEmail())
                ->from('taskflowtunisia.support@gmail.com') // الجيميل المربوط في .env مريغل 🌟
                ->to($orderUser->getUserIdentifier()) // إيميل الحساب المكنكتي اللّي شرى
                ->subject('Confirmation de votre commande #' . $commande->getId())
                ->htmlTemplate('emails/confirmation_commande.html.twig')
                ->context([
                    'commande' => $commande,
                    'user' => $orderUser
                ]);

            $mailer->send($email);
        } catch (\Exception $e) {
            // منع تبلوك الباج لو الـ كونيكسيون طاحت وقت الدفع
        }

        return $this->render('commande/success.html.twig', [
            'commande' => $commande,
        ]);
    }

    // 📋 عرض قائمة الطلبيات الخاصة بالمستخدم الحالي
    #[Route('/mes-commandes', name: 'app_commande_mes_commandes')]
    public function mesCommandes(CommandeRepository $commandeRepository): Response
    {
        // 1. التأكد من تسجيل الدخول
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        // 2. جلب الطلبيات المرتبطة بهذا المستخدم فقط، مرتبة من الأحدث للأقدم
        $commandes = $commandeRepository->findBy(
            ['user' => $this->getUser()],
            ['date' => 'DESC']
        );

        return $this->render('commande/mes_commandes.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    // 💳 باج اختيار طريقة الدفع
    #[Route('/commande/choix-paiement/{id}', name: 'app_commande_choix_paiement')]
    public function choixPaiement(Commande $commande): Response
    {
        if ($commande->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('commande/choix_paiement.html.twig', [
            'commande' => $commande,
        ]);
    }

    // 👑 دالة خاصة بالـ Admin لتغيير حالة الطلب إلى Payée يدوياً
    #[Route('/admin/commande/passer-a-payee/{id}', name: 'app_admin_commande_payee', methods: ['GET'])]
    public function passerAPayee(Commande $commande, EntityManagerInterface $em): Response
    {
        $commande->setStatus('Payée');
        $em->flush();

        $this->addFlash('success', 'La commande #' . $commande->getId() . ' a été marquée comme Payée.');

        return $this->redirectToRoute('app_commande_mes_commandes');
    }
}
