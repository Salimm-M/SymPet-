<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class CategorieFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        $categories = [
            'Informatique',
            'Téléphone',
            'Maison',
            'Cuisine',
            'Sport',
            'Mode',
            'Beauté',
            'Gaming'
        ];

        foreach ($categories as $catName) {

            $categorie = new Categorie();

            $categorie->setNom($catName)
                      ->setDescription($faker->paragraph(2));

            $manager->persist($categorie);
        }

        $manager->flush();
    }
}
