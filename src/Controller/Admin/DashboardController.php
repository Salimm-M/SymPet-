<?php

namespace App\Controller\Admin;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Produit;
use App\Entity\User;
use App\Repository\CommandeRepository;
use App\Repository\LigneCommandeRepository;
use App\Repository\UserRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private UserRepository          $userRepository,
        private CommandeRepository      $commandeRepository,
        private LigneCommandeRepository $ligneCommandeRepository,
    )
    {
    }

    public function index(): Response
    {
        $totalClients = $this->userRepository->count([]);
        $totalCommandes = $this->commandeRepository->count([]);
        $chiffreAffaires = $this->commandeRepository->getTotalRevenue();
        $commandesParMois = $this->commandeRepository->getCommandesParMois();
        $produitPlusVendu = $this->ligneCommandeRepository->getProduitPlusVendu();

        $labels = $dataCmd = $dataCA = [];
        foreach ($commandesParMois as $row) {
            $labels[] = sprintf('%02d/%d', $row['mois'], $row['annee']);
            $dataCmd[] = $row['nbCommandes'];
            $dataCA[] = round((float)$row['chiffre'], 2);
        }

        return $this->render('admin/dashboard.html.twig', [
            'totalClients' => $totalClients,
            'totalCommandes' => $totalCommandes,
            'chiffreAffaires' => $chiffreAffaires,
            'produitPlusVendu' => $produitPlusVendu,
            'labels' => json_encode($labels),
            'dataCommandes' => json_encode($dataCmd),
            'dataCA' => json_encode($dataCA),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('<span style="color:#6366f1">🐾 SymPet</span> Admin');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-chart-line');

        yield MenuItem::section('Catalogue');
        yield MenuItem::linkTo(ProduitCrudController::class, 'Produits', 'fa fa-box-open');
        yield MenuItem::linkTo(CategorieCrudController::class, 'Catégories', 'fa fa-tags');

        yield MenuItem::section('Ventes');
        yield MenuItem::linkTo(CommandeCrudController::class, 'Commandes', 'fa fa-shopping-cart');

        yield MenuItem::section('Utilisateurs');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fa fa-users');
    }
}
