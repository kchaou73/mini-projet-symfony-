<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/commandes')]
class CommandeController extends AbstractController
{
    #[Route('/', name: 'app_admin_commande_index', methods: ['GET'])]
    public function index(CommandeRepository $commandeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('commande/admin_index.html.twig', [
            'commandes' => $commandeRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_admin_commande_show', methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('commande/admin_show.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/{id}/valider', name: 'app_admin_commande_valider', methods: ['POST'])]
    public function valider(Commande $commande, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($commande->getStatus() !== 'en_attente') {
            $this->addFlash('error', 'Cette commande ne peut plus être modifiée.');
            return $this->redirectToRoute('app_admin_commande_index');
        }

        $commande->setStatus('validee');
        $em->flush();

        $this->addFlash('success', sprintf('La commande #%d a été validée avec succès.', $commande->getId()));

        return $this->redirectToRoute('app_admin_commande_index');
    }

    #[Route('/{id}/refuser', name: 'app_admin_commande_refuser', methods: ['POST'])]
    public function refuser(Commande $commande, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($commande->getStatus() !== 'en_attente') {
            $this->addFlash('error', 'Cette commande ne peut plus être modifiée.');
            return $this->redirectToRoute('app_admin_commande_index');
        }

        $commande->setStatus('refusee');

        // Restore stock for all products in this order
        foreach ($commande->getItems() as $item) {
            $produit = $item->getProduit();
            if ($produit) {
                $produit->setStock($produit->getStock() + $item->getQuantity());
            }
        }

        $em->flush();

        $this->addFlash('info', sprintf('La commande #%d a été refusée et les stocks ont été restaurés.', $commande->getId()));

        return $this->redirectToRoute('app_admin_commande_index');
    }
}
