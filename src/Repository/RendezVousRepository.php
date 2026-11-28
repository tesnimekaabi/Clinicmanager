<?php

namespace App\Repository;

use App\Entity\Medecin;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<RendezVous> */
class RendezVousRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RendezVous::class);
    }

    /** Detecte les chevauchements (medecin OU patient) : empeche les doubles reservations. */
    public function hasConflict(Medecin $medecin, Patient $patient, \DateTimeImmutable $debut, \DateTimeImmutable $fin): bool
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.identifiant)')
            ->andWhere('r.statut != :annule')
            ->andWhere('r.dateHeureDebut < :fin AND r.dateHeureFin > :debut')
            ->andWhere('r.medecin = :m OR r.patient = :p')
            ->setParameter('annule', RendezVous::ANNULE)
            ->setParameter('debut', $debut)->setParameter('fin', $fin)
            ->setParameter('m', $medecin)->setParameter('p', $patient)
            ->getQuery()->getSingleScalarResult() > 0;
    }

    /** Planning filtre selon l'utilisateur (principe du moindre privilege). */
    public function findForUser(Utilisateur $user, ?\DateTimeImmutable $jour = null): array
    {
        $qb = $this->createQueryBuilder('r')->addSelect('p', 'm')
            ->join('r.patient', 'p')->join('r.medecin', 'm')
            ->orderBy('r.dateHeureDebut', 'ASC');
        if ($user instanceof Patient) {
            $qb->andWhere('r.patient = :u')->setParameter('u', $user);
        } elseif ($user instanceof Medecin) {
            $qb->andWhere('r.medecin = :u')->setParameter('u', $user);
        }
        if ($jour) {
            $qb->andWhere('r.dateHeureDebut >= :d AND r.dateHeureDebut < :d2')
                ->setParameter('d', $jour->setTime(0, 0))->setParameter('d2', $jour->setTime(0, 0)->modify('+1 day'));
        }

        return $qb->getQuery()->getResult();
    }

    /** Statistiques non nominatives : [statut => nombre]. */
    public function statsForDay(\DateTimeImmutable $jour): array
    {
        $rows = $this->createQueryBuilder('r')->select('r.statut AS statut, COUNT(r.identifiant) AS n')
            ->andWhere('r.dateHeureDebut >= :d AND r.dateHeureDebut < :d2')
            ->setParameter('d', $jour->setTime(0, 0))->setParameter('d2', $jour->setTime(0, 0)->modify('+1 day'))
            ->groupBy('r.statut')->getQuery()->getArrayResult();

        return array_column($rows, 'n', 'statut');
    }
}
