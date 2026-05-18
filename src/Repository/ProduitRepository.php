<?php

namespace App\Repository;

use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Produit>
 */
class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    //    /**
    //     * @return Produit[] Returns an array of Produit objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Produit
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    // src/Repository/ProduitRepository.php

public function searchProducts(?string $searchTerm, ?int $categorieId): array
{
    $qb = $this->createQueryBuilder('p')
        ->leftJoin('p.categorie', 'c') // نربطو جدول المنتجات بجدول الـ Categorie
        ->addSelect('c');

    // 1. إذا المستخدم كتب اسم المنتج
    if ($searchTerm) {
        $qb->andWhere('p.nom LIKE :term')
           ->setParameter('term', '%'.$searchTerm.'%');
    }

    // 2. إذا المستخدم اختار catégorie معينة
    if ($categorieId) {
        $qb->andWhere('c.id = :catId')
           ->setParameter('catId', $categorieId);
    }

    return $qb->getQuery()->getResult();
}
}
