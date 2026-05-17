<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;

class CommandeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Commande::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Commande')
            ->setEntityLabelInPlural('Commandes')
            ->setDefaultSort(['date' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW); // les commandes sont créées par les clients
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            DateTimeField::new('date', 'Date'),
            ChoiceField::new('status', 'Statut')
                ->setChoices([
                    'En attente'  => 'en_attente',
                    'En cours'    => 'en_cours',
                    'Complétée'   => 'completee',
                    'Annulée'     => 'annulee',
                ])
                ->renderAsBadges([
                    'en_attente' => 'warning',
                    'en_cours'   => 'info',
                    'completee'  => 'success',
                    'annulee'    => 'danger',
                ]),
            MoneyField::new('total', 'Total')->setCurrency('TND'),
            AssociationField::new('user', 'Client')->setFormTypeOption('disabled', true),
        ];
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('status')->setChoices([
                'En attente' => 'en_attente',
                'En cours'   => 'en_cours',
                'Complétée'  => 'completee',
                'Annulée'    => 'annulee',
            ]));
    }
}
