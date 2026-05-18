<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\PaiementCarte;
use App\Form\PaiementCarteType;
use App\Repository\PaiementCarteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PaiementCarteController extends AbstractController
{
    // 🌟 دالة الدفع الخاصة بالعميل مع الـ Controls الكاملة للتاريخ ورقم الكارت
    #[Route('/commande/payer-carte/{id}', name: 'app_paiement_carte', methods: ['GET', 'POST'])]
    public function payerCarte(Commande $commande, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($commande->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // 1. جلب الـ error من الـ Session إذا كانت موجودة من الريفرش القديم
        $session = $request->getSession();
        $error = $session->get('paiement_error', null);

        // مسحها من الـ session فوراً بعد قراءتها باش ما تقعدش ديما تظهر
        $session->remove('paiement_error');

        if ($request->isMethod('POST')) {
            $numeroCarte = trim((string)$request->request->get('numero_carte'));
            $expiration = trim((string)$request->request->get('expiration'));

            // ⚠️ 1. التثبت من الـ 16 رقم
            if (!$numeroCarte || strlen($numeroCarte) !== 16 || !is_numeric($numeroCarte)) {
                $session->set('paiement_error', 'Le numéro de carte doit contenir exactement 16 chiffres !');
                return $this->redirectToRoute('app_paiement_carte', ['id' => $commande->getId()]);
            }

            // ⚠️ 2. التثبت من صيغة تاريخ الصلاحية وتفكيكه (MM/YY)
            if (!$expiration || !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiration, $matches)) {
                $session->set('paiement_error', 'Format de date invalide (Ex: 12/28) !');
                return $this->redirectToRoute('app_paiement_carte', ['id' => $commande->getId()]);
            } else {
                // تفكيك الشهر والعام اللّي دخلهم المستخدم
                $mois = (int)$matches[1];
                $annee = (int)('20' . $matches[2]); // يرجع مثلاً 2028

                // جلب الشهر والعام الحالي من السيستم أوتوماتيكياً
                $currentMonth = (int)date('m');
                $currentYear = (int)date('Y');

                // الـ Control الحاسب: يمنع أي تاريخ قبل تاريخ اليوم والشهر الحاليين
                if ($annee < $currentYear || ($annee === $currentYear && $mois < $currentMonth)) {
                    $session->set('paiement_error', 'La carte bancaire est expirée ! Elle doit être valide après la date d\'aujourd\'hui.');
                    return $this->redirectToRoute('app_paiement_carte', ['id' => $commande->getId()]);
                }
            }

            // ✅ إذا كل شيء صحيح وثبتنا من الشروط:
            $commande->setStatus('Payée');
            $entityManager->flush();

            return $this->redirectToRoute('app_commande_success', ['id' => $commande->getId()]);
        }

        return $this->render('paiement_carte/new.html.twig', [
            'commande' => $commande,
            'error' => $error // يمرر الخطأ الحقيقي الجاي من الـ Session للـ Twig
        ]);
    }

    // 👑 الـ CRUD القديم ملموم هوني ومعزول بمساره الخاص باش ما يتدخلش في فضاء العميل:
    #[Route('/paiement/carte', name: 'app_paiement_carte_index', methods: ['GET'])]
    public function index(PaiementCarteRepository $paiementCarteRepository): Response
    {
        return $this->render('paiement_carte/index.html.twig', [
            'paiement_cartes' => $paiementCarteRepository->findAll(),
        ]);
    }

    #[Route('/paiement/carte/new', name: 'app_paiement_carte_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $paiementCarte = new PaiementCarte();
        $form = $this->createForm(PaiementCarteType::class, $paiementCarte);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($paiementCarte);
            $entityManager->flush();

            return $this->redirectToRoute('app_paiement_carte_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('paiement_carte/new.html.twig', [
            'paiement_carte' => $paiementCarte,
            'form' => $form,
        ]);
    }

    #[Route('/paiement/carte/{id}', name: 'app_paiement_carte_show', methods: ['GET'])]
    public function show(PaiementCarte $paiementCarte): Response
    {
        return $this->render('paiement_carte/show.html.twig', [
            'paiement_carte' => $paiementCarte,
        ]);
    }

    #[Route('/paiement/carte/{id}/edit', name: 'app_paiement_carte_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, PaiementCarte $paiementCarte, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PaiementCarteType::class, $paiementCarte);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_paiement_carte_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('paiement_carte/edit.html.twig', [
            'paiement_carte' => $paiementCarte,
            'form' => $form,
        ]);
    }

    #[Route('/paiement/carte/{id}', name: 'app_paiement_carte_delete', methods: ['POST'])]
    public function delete(Request $request, PaiementCarte $paiementCarte, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$paiementCarte->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($paiementCarte);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_paiement_carte_index', [], Response::HTTP_SEE_OTHER);
    }
}
