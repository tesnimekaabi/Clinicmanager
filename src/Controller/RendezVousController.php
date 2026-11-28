<?php

namespace App\Controller;

use App\Entity\Medecin;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Repository\RendezVousRepository;
use App\Security\RendezVousVoter;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/rendez-vous')]
class RendezVousController extends AbstractController
{
    #[Route('', name: 'rdv_index')]
    public function index(Request $request, RendezVousRepository $repo): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }
        $user = $this->getUser();
        $jour = null;
        if (!$user instanceof Patient) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->query->get('date', date('Y-m-d')));
            $jour = $date ?: new \DateTimeImmutable('today');
        }

        return $this->render('rdv/index.html.twig', ['rdvs' => $repo->findForUser($user, $jour), 'jour' => $jour]);
    }

    #[Route('/nouveau', name: 'rdv_new')]
    public function new(Request $request, EntityManagerInterface $em, RendezVousRepository $repo, AuditLogger $audit): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Patient && !$this->isGranted('ROLE_SECRETAIRE')) {
            throw $this->createAccessDeniedException();
        }
        $actifs = fn (string $class) => fn (EntityRepository $er) => $er->createQueryBuilder('x')->andWhere('x.estActif = true')->orderBy('x.nom');

        $rdv = new RendezVous();
        $b = $this->createFormBuilder($rdv);
        if (!$user instanceof Patient) {
            $b->add('patient', EntityType::class, ['class' => Patient::class, 'query_builder' => $actifs(Patient::class), 'choice_label' => fn (Patient $p) => $p->getNom().' '.$p->getPrenom(), 'placeholder' => 'Choisir…']);
        }
        $b->add('medecin', EntityType::class, ['class' => Medecin::class, 'query_builder' => $actifs(Medecin::class), 'label' => 'Médecin', 'placeholder' => 'Choisir…',
            'choice_label' => fn (Medecin $m) => 'Dr '.$m->getNom().' — '.($m->getSpecialite()?->getNom() ?? 'Généraliste')])
            ->add('dateHeureDebut', DateTimeType::class, ['label' => 'Date et heure', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('motif', TextType::class);
        $form = $b->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($user instanceof Patient) {
                $rdv->setPatient($user); // jamais pris depuis la requete pour un patient
            }
            if (null === $rdv->getPatient()) {
                $form->addError(new FormError('Choisissez un patient.'));
            } elseif ($repo->hasConflict($rdv->getMedecin(), $rdv->getPatient(), $rdv->getDateHeureDebut(), $rdv->getDateHeureFin())) {
                $form->addError(new FormError('Ce créneau est déjà occupé (médecin ou patient).'));
            } else {
                $em->persist($rdv);
                $em->flush();
                $audit->log('RDV_CREE', $rdv);
                $this->addFlash('success', 'Rendez-vous enregistré.');

                return $this->redirectToRoute('rdv_index');
            }
        }

        return $this->render('form.html.twig', ['title' => 'Nouveau rendez-vous', 'form' => $form, 'back' => $this->generateUrl('rdv_index')]);
    }

    #[Route('/{id<\d+>}/annuler', name: 'rdv_cancel', methods: ['POST'])]
    public function cancel(RendezVous $rdv, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(RendezVousVoter::CANCEL, $rdv);
        if ($this->isCsrfTokenValid('rdv'.$rdv->getId(), (string) $request->request->get('_token'))) {
            $rdv->cancel();
            $em->flush();
            $audit->log('RDV_ANNULE', $rdv);
            $this->addFlash('success', 'Rendez-vous annulé.');
        }

        return $this->redirectToRoute('rdv_index');
    }

    #[Route('/{id<\d+>}/confirmer', name: 'rdv_confirm', methods: ['POST'])]
    public function confirm(RendezVous $rdv, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(RendezVousVoter::CONFIRM, $rdv);
        if ($this->isCsrfTokenValid('rdv'.$rdv->getId(), (string) $request->request->get('_token'))) {
            $rdv->confirm();
            $em->flush();
            $audit->log('RDV_CONFIRME', $rdv);
            $this->addFlash('success', 'Rendez-vous confirmé.');
        }

        return $this->redirectToRoute('rdv_index');
    }
}
