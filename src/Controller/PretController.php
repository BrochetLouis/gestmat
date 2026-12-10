<?php

namespace App\Controller;

use App\Entity\Materiel;
use App\Entity\Pret;
use App\Form\PretType;
use App\Repository\PretRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PretController extends AbstractController
{
    #[Route('/materiels/{id}/preter', name: 'app_pret_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function new(Request $request, Materiel $materiel, EntityManagerInterface $em): Response
    {
        if (!$materiel->estDisponible()) {
            $this->addFlash('danger', 'Ce matériel est déjà emprunté.');

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        $pret = new Pret();
        $pret->setMateriel($materiel);
        $pret->setDateDebut(new \DateTimeImmutable('today'));

        $form = $this->createForm(PretType::class, $pret);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($pret);
            $em->flush();

            $this->addFlash('success', 'Le prêt a été enregistré.');

            return $this->redirectToRoute('app_materiel_show', ['id' => $materiel->getId()]);
        }

        return $this->render('pret/new.html.twig', [
            'form' => $form,
            'materiel' => $materiel,
        ]);
    }

    #[Route('/prets/{id}/retour', name: 'app_pret_retour', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function retour(Request $request, Pret $pret, EntityManagerInterface $em): Response
    {
        $jeton = $request->getPayload()->getString('_token');

        if ($this->isCsrfTokenValid('retour' . $pret->getId(), $jeton)) {
            $pret->setDateRetour(new \DateTimeImmutable('today'));
            $em->flush();
            $this->addFlash('success', 'Le retour a été enregistré.');
        } else {
            $this->addFlash('danger', "Jeton invalide : le retour n'a pas été enregistré.");
        }

        return $this->redirectToRoute('app_materiel_show', ['id' => $pret->getMateriel()->getId()]);
    }

    #[Route('/prets', name: 'app_pret_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(PretRepository $repo): Response
    {
        return $this->render('pret/index.html.twig', [
            'prets' => $repo->findBy(
                ['emprunteur' => $this->getUser()],
                ['dateDebut' => 'DESC', 'id' => 'DESC']
            ),
        ]);
    }
}