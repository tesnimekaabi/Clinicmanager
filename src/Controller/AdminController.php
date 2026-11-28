<?php

namespace App\Controller;

use App\Entity\Administrateur;
use App\Entity\Medecin;
use App\Entity\Secretaire;
use App\Entity\Specialite;
use App\Entity\Utilisateur;
use App\Repository\JournalAuditRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PasswordStrength;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Zone administrateur (verrouillee par access_control ^/admin) : comptes et journal. Aucun acces aux dossiers medicaux. */
#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('/utilisateurs', name: 'admin_users')]
    public function users(EntityManagerInterface $em): Response
    {
        return $this->render('admin/users.html.twig', ['users' => $em->getRepository(Utilisateur::class)->findBy([], ['nom' => 'ASC'], 500)]);
    }

    #[Route('/utilisateurs/nouveau', name: 'admin_user_new')]
    public function new(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ValidatorInterface $validator, AuditLogger $audit): Response
    {
        $form = $this->createFormBuilder()
            ->add('type', ChoiceType::class, ['label' => 'Rôle', 'choices' => ['Médecin' => 'medecin', 'Secrétaire' => 'secretaire', 'Administrateur' => 'admin'], 'constraints' => [new NotBlank()]])
            ->add('prenom', TextType::class, ['label' => 'Prénom', 'constraints' => [new NotBlank(), new Length(max: 100)]])
            ->add('nom', TextType::class, ['constraints' => [new NotBlank(), new Length(max: 100)]])
            ->add('courriel', EmailType::class, ['constraints' => [new NotBlank(), new Email(), new Length(max: 180)]])
            ->add('numeroLicence', TextType::class, ['label' => 'N° de licence (médecin)', 'required' => false, 'constraints' => [new Length(max: 50)]])
            ->add('specialite', EntityType::class, ['class' => Specialite::class, 'choice_label' => 'nom', 'required' => false, 'label' => 'Spécialité (médecin)', 'placeholder' => '—'])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class, 'first_options' => ['label' => 'Mot de passe temporaire'], 'second_options' => ['label' => 'Confirmation'],
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'constraints' => [new NotBlank(), new Length(min: 12, max: 128), new PasswordStrength(minScore: PasswordStrength::STRENGTH_MEDIUM)],
            ])->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $d = $form->getData();
            $user = match ($d['type']) {
                'medecin' => (new Medecin())->setNumeroLicence($d['numeroLicence'])->setSpecialite($d['specialite']),
                'secretaire' => new Secretaire(),
                default => new Administrateur(),
            };
            $user->setPrenom($d['prenom'])->setNom($d['nom'])->setCourriel($d['courriel']);
            $violations = $validator->validate($user); // inclut l'unicite du courriel
            if (count($violations) > 0) {
                foreach ($violations as $v) {
                    $form->addError(new FormError($v->getMessage()));
                }
            } else {
                $user->setEmpreinteMotDePasse($hasher->hashPassword($user, $d['plainPassword']));
                $em->persist($user);
                $em->flush();
                $audit->log('UTILISATEUR_CREE', $user, 'role : '.$d['type']);
                $this->addFlash('success', 'Compte créé.');

                return $this->redirectToRoute('admin_users');
            }
        }

        return $this->render('form.html.twig', ['title' => 'Nouvel utilisateur', 'form' => $form, 'back' => $this->generateUrl('admin_users')]);
    }

    #[Route('/utilisateurs/{id<\d+>}/statut', name: 'admin_user_toggle', methods: ['POST'])]
    public function toggle(Utilisateur $user, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if ($this->isCsrfTokenValid('user'.$user->getId(), (string) $request->request->get('_token')) && $user->getId() !== $this->getUser()->getId()) {
            $user->setEstActif(!$user->isActif());
            $em->flush();
            $audit->log($user->isActif() ? 'UTILISATEUR_ACTIVE' : 'UTILISATEUR_DESACTIVE', $user);
        }

        return $this->redirectToRoute('admin_users');
    }

    #[Route('/utilisateurs/{id<\d+>}/deverrouiller', name: 'admin_user_unlock', methods: ['POST'])]
    public function unlock(Utilisateur $user, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if ($this->isCsrfTokenValid('user'.$user->getId(), (string) $request->request->get('_token'))) {
            $user->setTentativesEchouees(0);
            $em->flush();
            $audit->log('UTILISATEUR_DEVERROUILLE', $user);
        }

        return $this->redirectToRoute('admin_users');
    }

    #[Route('/audit', name: 'admin_audit')]
    public function audit(Request $request, JournalAuditRepository $repo, AuditLogger $audit): Response
    {
        $filtre = preg_match('/^[A-Z_]{3,60}$/', (string) $request->query->get('action', '')) ? $request->query->get('action') : null;
        $audit->log('AUDIT_CONSULTE'); // la consultation du journal est elle-meme tracee

        return $this->render('admin/audit.html.twig', ['entries' => $repo->findRecent($filtre), 'filtre' => $filtre]);
    }
}
