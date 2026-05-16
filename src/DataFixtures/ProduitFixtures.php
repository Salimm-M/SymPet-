<?php

namespace App\DataFixtures;

use App\Entity\Produit;
use App\Repository\CategorieRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class ProduitFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // نجيبو جميع catégories من DB
        $categories = $manager
            ->getRepository(\App\Entity\Categorie::class)
            ->findAll();

        for ($i = 1; $i <= 20; $i++) {

            $produit = new Produit();

            // catégorie random
            $categorieRandom = $categories[array_rand($categories)];

            $produit->setNom($faker->words(2, true))
                    ->setDescription($faker->paragraph(3))
                    ->setPrix($faker->randomFloat(2, 10, 500))
                    ->setStock(rand(1, 100))
                    ->setImage("https://picsum.photos/400?random=$i")
                    ->setCategorie($categorieRandom);   // 👈 هنا

            $manager->persist($produit);
        }

        $manager->flush();
    }
}
