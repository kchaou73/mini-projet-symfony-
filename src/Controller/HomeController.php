<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'produits' => $produitRepository->findAll(),
        ]);
    }

    #[Route('/shop/{id}', name: 'app_shop_show')]
    public function show(Produit $produit): Response
    {
        return $this->render('home/show.html.twig', [
            'produit' => $produit,
        ]);
    }
}