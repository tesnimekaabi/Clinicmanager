<?php

namespace App\Controller;

use App\Entity\Facture;
use App\Entity\RendezVous;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SECRETAIRE')]
class FactureController extends AbstractController
{
    #[Route('/factures', name: 'facture_index')]
    public function index(EntityManagerInterface $em): Response
    {
        $factures = $em->getRepository(Facture::class)->findBy([], ['dateEmission' => 'DESC'], 100);

        return $this->render('facture/index.html.twig', ['factures' => $factures]);
    }

    #[Route('/rendez-vous/{id<\d+>}/facture/nouvelle', name: 'facture_new')]
    public function new(RendezVous $rdv, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if (null !== $rdv->getFacture() || RendezVous::ANNULE === $rdv->getStatut()) {
            throw $this->createAccessDeniedException();
        }
        $facture = (new Facture())->setRendezVous($rdv);
        $form = $this->createFormBuilder($facture)
            ->add('montant', MoneyType::class, ['currency' => 'TND', 'html5' => true, 'scale' => 2])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($facture);
            $em->flush();
            $audit->log('FACTURE_CREEE', $facture);
            $this->addFlash('success', 'Facture créée.');

            return $this->redirectToRoute('facture_index');
        }

        return $this->render('form.html.twig', ['title' => 'Facturer le rendez-vous #'.$rdv->getId(), 'form' => $form, 'back' => $this->generateUrl('rdv_index')]);
    }

    #[Route('/factures/{id<\d+>}/payer', name: 'facture_pay', methods: ['POST'])]
    public function pay(Facture $facture, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if ($this->isCsrfTokenValid('facture'.$facture->getId(), (string) $request->request->get('_token'))) {
            $facture->markAsPaid();
            $em->flush();
            $audit->log('FACTURE_PAYEE', $facture);
        }

        return $this->redirectToRoute('facture_index');
    }
}
