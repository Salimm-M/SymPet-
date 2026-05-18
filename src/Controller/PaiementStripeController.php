<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\PaiementStripe;
use App\Form\PaiementStripeType;
use App\Repository\PaiementStripeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PaiementStripeController extends AbstractController
{
    // 🌟 خرجناها البرة وعطيناها مسار مباشر وفريد يخدم بالـ Session
    #[Route('/commande/payer-stripe/{id}', name: 'app_paiement_stripe', methods: ['GET', 'POST'])]
    public function payerStripe(Commande $commande, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($commande->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // 1. جلب الـ error من الـ Session إذا كانت موجودة
        $session = $request->getSession();
        $error = $session->get('stripe_error', null);

        // مسحها من الـ session فوراً بعد قراءتها
        $session->remove('stripe_error');

        if ($request->isMethod('POST')) {
            $numeroStripe = str_replace(' ', '', (string)$request->request->get('numero_stripe'));

            // ⚠️ Control Stripe: لا يقبل إلا بطاقة الاختبار الرسمية لـ Stripe
            if ($numeroStripe !== '4242424242424242') {
                $session->set('stripe_error', 'Carte Stripe refusée ! Veuillez utiliser la carte de test officielle (4242 4242 4242 4242).');
                return $this->redirectToRoute('app_paiement_stripe', ['id' => $commande->getId()]);
            }

            // ✅ إذا الكارطة صحيحة:
            $commande->setStatus('Payée');
            $entityManager->flush();

            return $this->redirectToRoute('app_commande_success', ['id' => $commande->getId()]);
        }

        return $this->render('paiement_stripe/new.html.twig', [
            'commande' => $commande,
            'error' => $error // 👈 مررنا الخطأ المباشر
        ]);
    }

    // 👑 الـ CRUD القديم ملموم ومحمي هوني بمساره الخاص:
    #[Route('/paiement/stripe', name: 'app_paiement_stripe_index', methods: ['GET'])]
    public function index(PaiementStripeRepository $paiementStripeRepository): Response
    {
        return $this->render('paiement_stripe/index.html.twig', [
            'paiement_stripes' => $paiementStripeRepository->findAll(),
        ]);
    }

    #[Route('/paiement/stripe/new', name: 'app_paiement_stripe_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $paiementStripe = new PaiementStripe();
        $form = $this->createForm(PaiementStripeType::class, $paiementStripe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($paiementStripe);
            $entityManager->flush();

            return $this->redirectToRoute('app_paiement_stripe_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('paiement_stripe/new.html.twig', [
            'paiement_stripe' => $paiementStripe,
            'form' => $form,
        ]);
    }

    #[Route('/paiement/stripe/{id}', name: 'app_paiement_stripe_show', methods: ['GET'])]
    public function show(PaiementStripe $paiementStripe): Response
    {
        return $this->render('paiement_stripe/show.html.twig', [
            'paiement_stripe' => $paiementStripe,
        ]);
    }

    #[Route('/paiement/stripe/{id}/edit', name: 'app_paiement_stripe_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, PaiementStripe $paiementStripe, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PaiementStripeType::class, $paiementStripe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_paiement_stripe_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('paiement_stripe/edit.html.twig', [
            'paiement_stripe' => $paiementStripe,
            'form' => $form,
        ]);
    }

    #[Route('/paiement/stripe/{id}', name: 'app_paiement_stripe_delete', methods: ['POST'])]
    public function delete(Request $request, PaiementStripe $paiementStripe, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$paiementStripe->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($paiementStripe);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_paiement_stripe_index', [], Response::HTTP_SEE_OTHER);
    }
}
