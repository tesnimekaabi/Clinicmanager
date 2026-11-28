<?php

namespace App\Repository;

use App\Entity\JournalAudit;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<JournalAudit> */
class JournalAuditRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JournalAudit::class);
    }

    public function countSince(string $action, \DateTimeImmutable $depuis, ?Utilisateur $user = null, ?string $details = null): int
    {
        $qb = $this->createQueryBuilder('j')->select('COUNT(j.identifiant)')
            ->andWhere('j.action = :a')->andWhere('j.dateCreation >= :s')
            ->setParameter('a', $action)->setParameter('s', $depuis);
        if ($user) {
            $qb->andWhere('j.utilisateur = :u')->setParameter('u', $user);
        }
        if (null !== $details) {
            $qb->andWhere('j.details = :d')->setParameter('d', mb_substr($details, 0, 255));
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findRecent(?string $filtre = null, bool $alertesSeulement = false, int $limit = 200): array
    {
        $qb = $this->createQueryBuilder('j')->addSelect('u')->leftJoin('j.utilisateur', 'u')
            ->orderBy('j.dateCreation', 'DESC')->addOrderBy('j.identifiant', 'DESC')->setMaxResults($limit);
        if ($alertesSeulement) {
            $qb->andWhere('j.action LIKE :alerte')->setParameter('alerte', 'ALERTE\_%');
        }
        if ($filtre) {
            $qb->andWhere('j.action = :f')->setParameter('f', $filtre);
        }

        return $qb->getQuery()->getResult();
    }
}
