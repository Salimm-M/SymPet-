<?php

namespace App\Controller;

use App\Entity\PaiementCarte;
use App\Form\PaiementCarteType;
use App\Repository\PaiementCarteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/paiement/carte')]
final class PaiementCarteController extends AbstractController
{
    #[Route(name: 'app_paiement_carte_index', methods: ['GET'])]
    public function index(PaiementCarteRepository $paiementCarteRepository): Response
    {
        return $this->render('paiement_carte/index.html.twig', [
            'paiement_cartes' => $paiementCarteRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_paiement_carte_new', methods: ['GET', 'POST'])]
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

    #[Route('/{id}', name: 'app_paiement_carte_show', methods: ['GET'])]
    public function show(PaiementCarte $paiementCarte): Response
    {
        return $this->render('paiement_carte/show.html.twig', [
            'paiement_carte' => $paiementCarte,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_paiement_carte_edit', methods: ['GET', 'POST'])]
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

    #[Route('/{id}', name: 'app_paiement_carte_delete', methods: ['POST'])]
    public function delete(Request $request, PaiementCarte $paiementCarte, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$paiementCarte->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($paiementCarte);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_paiement_carte_index', [], Response::HTTP_SEE_OTHER);
    }
}
