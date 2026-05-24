<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\CommandeItem;
use App\Repository\ProduitRepository;
use App\Service\OrderMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/cart')]
class CartController extends AbstractController
{
    #[Route('/', name: 'app_cart_index', methods: ['GET'])]
    public function index(SessionInterface $session, ProduitRepository $produitRepository): Response
    {
        $cart = $session->get('cart', []);
        $cartData = [];
        $total = 0;

        foreach ($cart as $id => $quantity) {
            $produit = $produitRepository->find($id);
            if ($produit) {
                $subtotal = $produit->getPrice() * $quantity;
                $total += $subtotal;
                $cartData[] = [
                    'produit' => $produit,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }
        }

        return $this->render('cart/index.html.twig', [
            'items' => $cartData,
            'total' => $total,
        ]);
    }

    #[Route('/add/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(int $id, SessionInterface $session, ProduitRepository $produitRepository): Response
    {
        $produit = $produitRepository->find($id);
        if (!$produit) {
            $this->addFlash('error', 'Produit introuvable.');
            return $this->redirectToRoute('app_home');
        }

        if ($produit->getStock() <= 0) {
            $this->addFlash('error', 'Ce produit est en rupture de stock.');
            return $this->redirectToRoute('app_home');
        }

        $cart = $session->get('cart', []);

        if (!empty($cart[$id])) {
            if ($cart[$id] >= $produit->getStock()) {
                $this->addFlash('warning', 'Vous avez atteint la limite du stock disponible.');
                return $this->redirectToRoute('app_cart_index');
            }
            $cart[$id]++;
        } else {
            $cart[$id] = 1;
        }

        $session->set('cart', $cart);
        $this->addFlash('success', 'Produit ajouté au panier.');

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/remove/{id}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(int $id, SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);

        if (!empty($cart[$id])) {
            if ($cart[$id] > 1) {
                $cart[$id]--;
            } else {
                unset($cart[$id]);
            }
        }

        $session->set('cart', $cart);
        $this->addFlash('info', 'Panier mis à jour.');

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/delete/{id}', name: 'app_cart_delete', methods: ['POST'])]
    public function delete(int $id, SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);

        if (isset($cart[$id])) {
            unset($cart[$id]);
        }

        $session->set('cart', $cart);
        $this->addFlash('info', 'Produit retiré du panier.');

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/clear', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(SessionInterface $session): Response
    {
        $session->remove('cart');
        $this->addFlash('info', 'Panier vidé.');

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/checkout', name: 'app_cart_checkout', methods: ['POST'])]
    public function checkout(
        SessionInterface $session,
        ProduitRepository $produitRepository,
        EntityManagerInterface $em,
        OrderMailer $orderMailer
    ): Response {
        // Enforce user is logged in
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $user = $this->getUser();
        $cart = $session->get('cart', []);

        if (empty($cart)) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_home');
        }

        $commande = new Commande();
        $commande->setUser($user);
        $totalPrice = 0;

        foreach ($cart as $id => $quantity) {
            $produit = $produitRepository->find($id);
            if (!$produit) {
                continue;
            }

            // Check stock again
            if ($produit->getStock() < $quantity) {
                $this->addFlash('error', sprintf('Stock insuffisant pour le produit %s (disponible: %d).', $produit->getTitle(), $produit->getStock()));
                return $this->redirectToRoute('app_cart_index');
            }

            // Decrement product stock
            $produit->setStock($produit->getStock() - $quantity);

            $commandeItem = new CommandeItem();
            $commandeItem->setProduit($produit);
            $commandeItem->setQuantity($quantity);
            $commandeItem->setPrice($produit->getPrice());
            $commande->addItem($commandeItem);

            $totalPrice += $produit->getPrice() * $quantity;
            $em->persist($commandeItem);
        }

        $commande->setTotalPrice($totalPrice);
        $em->persist($commande);
        $em->flush();

        // Send email via OrderMailer
        try {
            $orderMailer->sendNewOrderEmail($commande);
        } catch (\Exception $e) {
            // Keep going even if mail fails, but log/flash it
            $this->addFlash('warning', 'Commande enregistrée, mais l\'envoi de l\'email de notification a échoué (vérifiez votre MAILER_DSN dans le .env).');
        }

        // Clear cart
        $session->remove('cart');

        $this->addFlash('success', 'Votre commande a été enregistrée avec succès ! L\'administration va la valider sous peu.');

        return $this->redirectToRoute('app_home');
    }
}
