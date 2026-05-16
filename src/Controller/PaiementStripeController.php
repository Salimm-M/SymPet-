<?php

namespace App\Controller;

use App\Entity\PaiementStripe;
use App\Form\PaiementStripeType;
use App\Repository\PaiementStripeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/paiement/stripe')]
final class PaiementStripeController extends AbstractController
{
    #[Route(name: 'app_paiement_stripe_index', methods: ['GET'])]
    public function index(PaiementStripeRepository $paiementStripeRepository): Response
    {
        return $this->render('paiement_stripe/index.html.twig', [
            'paiement_stripes' => $paiementStripeRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_paiement_stripe_new', methods: ['GET', 'POST'])]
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

    #[Route('/{id}', name: 'app_paiement_stripe_show', methods: ['GET'])]
    public function show(PaiementStripe $paiementStripe): Response
    {
        return $this->render('paiement_stripe/show.html.twig', [
            'paiement_stripe' => $paiementStripe,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_paiement_stripe_edit', methods: ['GET', 'POST'])]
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

    #[Route('/{id}', name: 'app_paiement_stripe_delete', methods: ['POST'])]
    public function delete(Request $request, PaiementStripe $paiementStripe, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$paiementStripe->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($paiementStripe);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_paiement_stripe_index', [], Response::HTTP_SEE_OTHER);
    }
}
