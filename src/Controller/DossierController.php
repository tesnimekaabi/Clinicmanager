<?php

namespace App\Controller;

use App\Entity\DossierMedical;
use App\Entity\Patient;
use App\Security\DossierVoter;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DossierController extends AbstractController
{
    #[Route('/mon-dossier', name: 'dossier_mine')]
    public function mine(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Patient || null === $user->getDossier()) {
            throw $this->createNotFoundException();
        }

        return $this->redirectToRoute('dossier_show', ['id' => $user->getDossier()->getId()]);
    }

    #[Route('/dossiers/{id<\d+>}', name: 'dossier_show')]
    public function show(DossierMedical $dossier, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(DossierVoter::VIEW, $dossier);
        $audit->log('DOSSIER_CONSULTE', $dossier);

        return $this->render('dossier/show.html.twig', ['dossier' => $dossier]);
    }

    #[Route('/dossiers/{id<\d+>}/modifier', name: 'dossier_edit')]
    public function edit(DossierMedical $dossier, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        $this->denyAccessUnlessGranted(DossierVoter::EDIT, $dossier);
        $groupes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $form = $this->createFormBuilder($dossier)
            ->add('groupeSanguin', ChoiceType::class, ['choices' => array_combine($groupes, $groupes), 'required' => false, 'placeholder' => 'Inconnu'])
            ->add('allergiesChiffrees', TextareaType::class, ['label' => 'Allergies', 'required' => false, 'attr' => ['rows' => 3]])
            ->add('antecedentsChiffres', TextareaType::class, ['label' => 'Antécédents', 'required' => false, 'attr' => ['rows' => 5]])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $audit->log('DOSSIER_MODIFIE', $dossier);
            $this->addFlash('success', 'Dossier mis à jour.');

            return $this->redirectToRoute('dossier_show', ['id' => $dossier->getId()]);
        }

        return $this->render('form.html.twig', ['title' => 'Modifier le dossier médical', 'form' => $form, 'back' => $this->generateUrl('dossier_show', ['id' => $dossier->getId()])]);
    }
}
