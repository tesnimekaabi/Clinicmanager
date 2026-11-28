<?php

namespace App\Controller;

use App\Entity\Consultation;
use App\Entity\DossierMedical;
use App\Entity\Ordonnance;
use App\Entity\RendezVous;
use App\Security\ConsultationVoter;
use App\Security\RendezVousVoter;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ConsultationController extends AbstractController
{
    #[Route('/rendez-vous/{id<\d+>}/consultation/nouvelle', name: 'consultation_new')]
    public function new(RendezVous $rdv, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(RendezVousVoter::CONSULT, $rdv);

        $c = new Consultation();
        $form = $this->createFormBuilder($c)
            ->add('diagnosticChiffre', TextareaType::class, ['label' => 'Diagnostic', 'attr' => ['rows' => 4]])
            ->add('notesChiffrees', TextareaType::class, ['label' => 'Observations', 'required' => false, 'attr' => ['rows' => 6]])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $patient = $rdv->getPatient();
            if (null === $patient->getDossier()) {
                $patient->setDossier(new DossierMedical());
            }
            $c->setDossier($patient->getDossier())->setMedecin($rdv->getMedecin())->setRendezVous($rdv);
            $rdv->terminer();
            $em->persist($c);
            $em->flush();
            $audit->log('CONSULTATION_CREE', $c);
            $this->addFlash('success', 'Consultation enregistrée.');

            return $this->redirectToRoute('consultation_show', ['id' => $c->getId()]);
        }

        return $this->render('form.html.twig', ['title' => 'Consultation — '.$rdv->getPatient()->getNomComplet(), 'form' => $form, 'back' => $this->generateUrl('rdv_index')]);
    }

    #[Route('/consultations/{id<\d+>}', name: 'consultation_show')]
    public function show(Consultation $c, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(ConsultationVoter::VIEW, $c);
        $audit->log('CONSULTATION_CONSULTEE', $c);

        return $this->render('consultation/show.html.twig', ['c' => $c]);
    }

    #[Route('/consultations/{id<\d+>}/modifier', name: 'consultation_edit')]
    public function edit(Consultation $c, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(ConsultationVoter::EDIT, $c);
        $avant = [$c->getDiagnosticChiffre(), $c->getNotesChiffrees()];
        $form = $this->createFormBuilder($c)
            ->add('diagnosticChiffre', TextareaType::class, ['label' => 'Diagnostic', 'attr' => ['rows' => 4]])
            ->add('notesChiffrees', TextareaType::class, ['label' => 'Observations', 'required' => false, 'attr' => ['rows' => 6]])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $champs = array_filter([
                $avant[0] !== $c->getDiagnosticChiffre() ? 'diagnostic' : null,
                $avant[1] !== $c->getNotesChiffrees() ? 'observations' : null,
            ]);
            $c->touch();
            $em->flush();
            // La trace indique QUOI a change, jamais le contenu medical lui-meme.
            $audit->log('CONSULTATION_MODIFIEE', $c, 'champs : '.($champs ? implode(', ', $champs) : 'aucun'));
            $this->addFlash('success', 'Consultation mise à jour.');

            return $this->redirectToRoute('consultation_show', ['id' => $c->getId()]);
        }

        return $this->render('form.html.twig', ['title' => 'Modifier la consultation', 'form' => $form, 'back' => $this->generateUrl('consultation_show', ['id' => $c->getId()])]);
    }

    #[Route('/consultations/{id<\d+>}/ordonnance/nouvelle', name: 'ordonnance_new')]
    public function ordonnance(Consultation $c, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(ConsultationVoter::EDIT, $c);
        $o = (new Ordonnance())->setConsultation($c);
        $form = $this->createFormBuilder($o)
            ->add('medicament', TextType::class, ['label' => 'Médicament'])
            ->add('posologie', TextType::class)
            ->add('duree', TextType::class, ['label' => 'Durée'])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($o);
            $em->flush();
            $audit->log('ORDONNANCE_CREEE', $o);
            $this->addFlash('success', 'Ordonnance ajoutée.');

            return $this->redirectToRoute('consultation_show', ['id' => $c->getId()]);
        }

        return $this->render('form.html.twig', ['title' => 'Nouvelle ordonnance', 'form' => $form, 'back' => $this->generateUrl('consultation_show', ['id' => $c->getId()])]);
    }
}
