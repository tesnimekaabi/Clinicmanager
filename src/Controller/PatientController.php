<?php

namespace App\Controller;

use App\Entity\DossierMedical;
use App\Entity\Patient;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PasswordStrength;

/** Gestion administrative des patients : reservee aux secretaires (aucune donnee medicale ici). */
#[Route('/patients')]
#[IsGranted('ROLE_SECRETAIRE')]
class PatientController extends AbstractController
{
    #[Route('', name: 'patient_index')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $q = trim((string) $request->query->get('q', ''));
        $qb = $em->getRepository(Patient::class)->createQueryBuilder('p')->orderBy('p.nom')->addOrderBy('p.prenom')->setMaxResults(100);
        if ('' !== $q) {
            $like = '%'.addcslashes(mb_substr($q, 0, 100), '%_\\').'%';
            $qb->andWhere('p.nom LIKE :q OR p.prenom LIKE :q OR p.courriel LIKE :q')->setParameter('q', $like);
        }

        return $this->render('patient/index.html.twig', ['patients' => $qb->getQuery()->getResult(), 'q' => $q]);
    }

    #[Route('/nouveau', name: 'patient_new')]
    public function new(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, AuditLogger $audit): Response
    {
        $patient = new Patient();
        $form = $this->buildForm($patient, true);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $patient->setEmpreinteMotDePasse($hasher->hashPassword($patient, $form->get('plainPassword')->getData()));
            $patient->setDossier(new DossierMedical());
            $em->persist($patient);
            $em->flush();
            $audit->log('PATIENT_CREE', $patient);
            $this->addFlash('success', 'Patient créé.');

            return $this->redirectToRoute('patient_show', ['id' => $patient->getId()]);
        }

        return $this->render('form.html.twig', ['title' => 'Nouveau patient', 'form' => $form, 'back' => $this->generateUrl('patient_index')]);
    }

    #[Route('/{id<\d+>}', name: 'patient_show')]
    public function show(Patient $patient, AuditLogger $audit): Response
    {
        $audit->log('PATIENT_CONSULTE', $patient);

        return $this->render('patient/show.html.twig', ['patient' => $patient]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'patient_edit')]
    public function edit(Patient $patient, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        $form = $this->buildForm($patient, false);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $audit->log('PATIENT_MODIFIE', $patient);
            $this->addFlash('success', 'Informations mises à jour.');

            return $this->redirectToRoute('patient_show', ['id' => $patient->getId()]);
        }

        return $this->render('form.html.twig', ['title' => 'Modifier le patient', 'form' => $form, 'back' => $this->generateUrl('patient_show', ['id' => $patient->getId()])]);
    }

    private function buildForm(Patient $patient, bool $new): FormInterface
    {
        $b = $this->createFormBuilder($patient)
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('courriel', EmailType::class, ['label' => 'Courriel'])
            ->add('dateNaissance', DateType::class, ['label' => 'Date de naissance', 'widget' => 'single_text', 'input' => 'datetime_immutable', 'required' => false])
            ->add('telephone', TextType::class, ['label' => 'Téléphone', 'required' => false])
            ->add('numeroAssurance', TextType::class, ['label' => "N° d'assurance", 'required' => false]);
        if ($new) {
            $b->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class, 'mapped' => false,
                'first_options' => ['label' => 'Mot de passe temporaire'], 'second_options' => ['label' => 'Confirmation'],
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'constraints' => [new NotBlank(), new Length(min: 12, max: 128), new PasswordStrength(minScore: PasswordStrength::STRENGTH_MEDIUM)],
            ]);
        }

        return $b->getForm();
    }
}
