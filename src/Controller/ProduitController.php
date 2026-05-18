<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Form\ProduitType;
use App\Repository\ProduitRepository;
use App\Repository\CategorieRepository; // 👈 زدنا هذا باش نجبدو الـ catégories للـ select
use App\Service\PaginationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/produit')]
final class ProduitController extends AbstractController
{
    #[Route(name: 'app_produit_index', methods: ['GET'])]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('produit/index.html.twig', [
            'produits' => $produitRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_produit_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $produit = new Produit();
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($produit);
            $entityManager->flush();

            return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/new.html.twig', [
            'produit' => $produit,
            'form' => $form,
        ]);
    }

    #[Route('/show/{id}', name: 'app_produit_show', methods: ['GET'])]
    public function show(Produit $produit): Response
    {
        return $this->render('produit/show.html.twig', [
            'produit' => $produit,
        ]);
    }

    #[Route('/edit/{id}', name: 'app_produit_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/edit.html.twig', [
            'produit' => $produit,
            'form' => $form,
        ]);
    }

    #[Route('/delete/{id}', name: 'app_produit_delete', methods: ['POST'])]
    public function delete(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$produit->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($produit);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/vitrine', name: 'app_produit_vitrine')]
    public function vitrine(
        ProduitRepository $produitRepository,
        CategorieRepository $categorieRepository, // 👈 جلب الـ Repo الجديد
        PaginationService $paginationService,
        Request $request
    ): Response {

        // 1. جلب معطيات الـ Formulaire من الـ URL
        $searchTerm = $request->query->get('search');
        $categorieId = $request->query->get('categorie');

        // 2. بناء الـ Query ديناميكياً حسب الفلترة
        $qb = $produitRepository->createQueryBuilder('p')
            ->leftJoin('p.categorie', 'c')
            ->addSelect('c')
            ->orderBy('p.id', 'DESC');

        if ($searchTerm) {
            $qb->andWhere('p.nom LIKE :term')
               ->setParameter('term', '%'.$searchTerm.'%');
        }

        if ($categorieId) {
            $qb->andWhere('c.id = :catId')
               ->setParameter('catId', $categorieId);
        }

        $query = $qb->getQuery();

        // 3. تمرير الـ Query المفلترة للـ PaginationService (8 منتجات في الصفحة)
        $produits = $paginationService->paginate($query, 8);

        // 4. جلب كل الـ catégories باش يعرضهم الـ Twig في الـ Select menu
        $categories = $categorieRepository->findAll();

        return $this->render('produit/vitrine.html.twig', [
            'produits' => $produits,
            'categories' => $categories,
            'searchTerm' => $searchTerm,
            'selectedCategorie' => $categorieId,
        ]);
    }
}
