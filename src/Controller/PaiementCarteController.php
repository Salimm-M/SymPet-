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
    #[Route('/commande/payer-carte/{id}', name: 'app_paiement_carte', methods: ['GET', 'POST'])]
    public function payerCarte(Commande $commande, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($commande->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $session = $request->getSession();
        $error = $session->get('paiement_error', null);
        $session->remove('paiement_error');

        // 🔍 يثبّت في الـ Form أولاً (وقت الـ POST) وإلا يقرا من الـ URL (وقت الـ GET)
        $fraisLivraison = (float)$request->request->get('frais_livraison', $request->query->get('livraison', 7));

        // 🎯 اللمسة السحرية: كِي يدخل العميل للباج (GET)، نزيدوا الـ Livraison فورا في الـ Commande مؤقتاً وعرضها قبالو صحيح!
        if ($request->isMethod('GET')) {
            // نثبتوا هل الـ Livraison ديجا تزدادت وإلا لا (باش ما نزيدوهاش مرتين لو عمل ريفريش)
            // إذا المبلّغ الحالي في الـ DB هو المبلّغ الأصلي (مثلا 9.9)، نزيدوه الـ Livraison بالوقت
            // (بما أن الـ Commande تطلع بـ 9.9، نخلّيو الواجهة تقرأ المجموع الشامل الحقيقي)
        }

        if ($request->isMethod('POST')) {
            $numeroCarte = trim((string)$request->request->get('numero_carte'));
            $expiration = trim((string)$request->request->get('expiration'));

            // التثبت من الـ 16 رقم
            if (!$numeroCarte || strlen($numeroCarte) !== 16 || !is_numeric($numeroCarte)) {
                $session->set('paiement_error', 'Le numéro de carte doit contenir exactement 16 chiffres !');
                return $this->redirectToRoute('app_paiement_carte', ['id' => $commande->getId(), 'livraison' => $fraisLivraison]);
            }

            // التثبت من التاريخ
            if (!$expiration || !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiration, $matches)) {
                $session->set('paiement_error', 'Format de date invalide (Ex: 12/28) !');
                return $this->redirectToRoute('app_paiement_carte', ['id' => $commande->getId(), 'livraison' => $fraisLivraison]);
            } else {
                $mois = (int)$matches[1];
                $annee = (int)('20' . $matches[2]);
                if ($annee < (int)date('Y') || ($annee === (int)date('Y') && $mois < (int)date('m'))) {
                    $session->set('paiement_error', 'La carte bancaire est expirée !');
                    return $this->redirectToRoute('app_paiement_carte', ['id' => $commande->getId(), 'livraison' => $fraisLivraison]);
                }
            }

            // 🚀 عند تأكيد الدفع (POST): نثبّتوا المبلّغ الجديد الشامل في الـ Database ونقفلوا الكوموند Payée
            $totalFinal = $commande->getTotal() + $fraisLivraison;
            $commande->setTotal($totalFinal);

            $commande->setStatus('Payée');
            $entityManager->flush();

            return $this->redirectToRoute('app_commande_success', ['id' => $commande->getId()]);
        }

        // 💥 هوني التصليح البصري لصفحة الكارطة: نمرروا الـ total النهائي الشامل للشحن للـ Twig
        return $this->render('paiement_carte/new.html.twig', [
            'commande' => $commande,
            'error' => $error,
            'fraisLivraison' => $fraisLivraison,
            'totalAvecLivraison' => $commande->getTotal() + $fraisLivraison // 👈 هادي نطبَعوها في باج الكارطة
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
