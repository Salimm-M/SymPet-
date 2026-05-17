<?php

namespace App\Repository;

use App\Entity\Commande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    public function getTotalRevenue(): float
    {
        return (float) $this->createQueryBuilder('c')
            ->select('SUM(c.total)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
    }

    public function getCommandesParMois(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
        SELECT
            MONTH(date) as mois,
            YEAR(date) as annee,
            COUNT(id) as nbCommandes,
            SUM(total) as chiffre
        FROM commande
        WHERE date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY annee, mois
        ORDER BY annee ASC, mois ASC
    ";

        return $conn->executeQuery($sql)->fetchAllAssociative();
    }
}
