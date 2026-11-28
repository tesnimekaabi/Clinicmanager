<?php

namespace App\Controller;

use App\Entity\Patient;
use App\Repository\JournalAuditRepository;
use App\Repository\RendezVousRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function index(RendezVousRepository $rdvs, JournalAuditRepository $audit): Response
    {
        $user = $this->getUser();
        $today = new \DateTimeImmutable('today');
        $data = ['stats' => $rdvs->statsForDay($today), 'rdvs' => [], 'alertes' => []];

        if ($this->isGranted('ROLE_ADMIN')) {
            // L'administrateur voit des statistiques non nominatives et les alertes, jamais de donnees medicales.
            $data['alertes'] = $audit->findRecent(null, true, 15);
        } elseif ($user instanceof Patient) {
            $data['stats'] = [];
            $data['rdvs'] = array_filter($rdvs->findForUser($user), fn ($r) => $r->getDateHeureDebut() >= $today);
        } else {
            $data['rdvs'] = $rdvs->findForUser($user, $today);
        }

        return $this->render('dashboard.html.twig', $data);
    }
}
