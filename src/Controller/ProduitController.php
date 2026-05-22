<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Form\ProduitType;
use App\Entity\ProductImage;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/produit')]
class ProduitController extends AbstractController
{
    #[Route('/', name: 'app_produit_index', methods: ['GET'])]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('produit/index.html.twig', [
            'produits' => $produitRepository->findAll(),
        ]);
    }

#[Route('/new', name: 'app_produit_new', methods: ['GET', 'POST'])]
public function new(
    Request $request,
    EntityManagerInterface $entityManager,
    SluggerInterface $slugger
): Response {

    $produit = new Produit();
    $form = $this->createForm(ProduitType::class, $produit);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {

        // Auto-generate product code
        $category = $produit->getCategory();
        $prefix = $category
            ? strtoupper(substr($category->getName(), 0, 3))
            : 'PRD';

        $produit->setProductcode($prefix . '-' . strtoupper(substr(uniqid(), -6)));

        // -----------------------
        // MAIN IMAGE
        // -----------------------
        $imageFile = $form->get('image')->getData();

        if ($imageFile) {

            $originalFilename = pathinfo(
                $imageFile->getClientOriginalName(),
                PATHINFO_FILENAME
            );

            $safeFilename = $slugger->slug($originalFilename);

            $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

            try {
                $imageFile->move(
                    $this->getParameter('images_directory'),
                    $newFilename
                );

                $produit->setImage($newFilename);

            } catch (FileException $e) {
                $this->addFlash('error', 'Image upload failed.');
            }
        }

        // -----------------------
        // GALLERY IMAGES (FIXED)
        // -----------------------
        $galleryFiles = $form->get('galleryImages')->getData();

        if ($galleryFiles) {

            foreach ($galleryFiles as $galleryFile) {

                if (!$galleryFile) {
                    continue;
                }

                $originalFilename = pathinfo(
                    $galleryFile->getClientOriginalName(),
                    PATHINFO_FILENAME
                );

                $safeFilename = $slugger->slug($originalFilename);

                $newFilename = $safeFilename . '-' . uniqid() . '.' . $galleryFile->guessExtension();

                try {

                    $galleryFile->move(
                        $this->getParameter('images_directory'),
                        $newFilename
                    );

                    $image = new ProductImage();
                    $image->setFilename($newFilename);
                    $image->setProduit($produit);

                    $entityManager->persist($image);

                } catch (FileException $e) {
                    $this->addFlash('error', 'Gallery image upload failed.');
                }
            }
        }

        // SAVE EVERYTHING
        $entityManager->persist($produit);
        $entityManager->flush();

        $this->addFlash('success', 'Product created — Code: ' . $produit->getProductcode());

        return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
    }

    return $this->renderForm('produit/new.html.twig', [
        'produit' => $produit,
        'form'    => $form,
        'button_label' => 'Create Product',
    ]);
}

    #[Route('/{id}', name: 'app_produit_show', methods: ['GET'])]
    public function show(Produit $produit): Response
    {
        return $this->render('produit/show.html.twig', [
            'produit' => $produit,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_produit_edit', methods: ['GET', 'POST'])]
public function edit(Request $request, Produit $produit, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
{
    $form = $this->createForm(ProduitType::class, $produit);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {

        // Regenerate code only if missing
        if (!$produit->getProductcode()) {
            $category = $produit->getCategory();
            $prefix = $category
                ? strtoupper(substr($category->getName(), 0, 3))
                : 'PRD';
            $produit->setProductcode($prefix . '-' . strtoupper(substr(uniqid(), -6)));
        }

        // Handle main image upload
        $imageFile = $form->get('image')->getData();
        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();
            try {
                $imageFile->move(
                    $this->getParameter('images_directory'),
                    $newFilename
                );
            } catch (FileException $e) {
                $this->addFlash('error', 'Image upload failed.');
            }
            $produit->setImage($newFilename);
        }

        // Handle gallery images upload
        $galleryFiles = $form->get('galleryImages')->getData();
        foreach ($galleryFiles as $galleryFile) {
            $originalFilename = pathinfo($galleryFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $galleryFile->guessExtension();
            try {
                $galleryFile->move(
                    $this->getParameter('images_directory'),
                    $newFilename
                );
                $image = new \App\Entity\ProductImage();
                $image->setFilename($newFilename);
                $produit->addImage($image);
            } catch (FileException $e) {
                $this->addFlash('error', 'Gallery image upload failed.');
            }
        }

        $entityManager->flush();

        $this->addFlash('success', 'Product updated successfully.');
        return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
    }

    return $this->renderForm('produit/edit.html.twig', [
        'produit' => $produit,
        'form'    => $form,
        'button_label' => 'Update Product',
    ]);
}
    #[Route('/{id}', name: 'app_produit_delete', methods: ['POST'])]
    public function delete(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $produit->getId(), $request->request->get('_token'))) {
            $entityManager->remove($produit);
            $entityManager->flush();
        }

        $this->addFlash('success', 'Product deleted.');
        return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
    }
}