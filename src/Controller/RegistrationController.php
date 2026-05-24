<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        if ($request->isMethod('POST')) {
            $fullName = trim($request->request->get('full_name', ''));
            $email = trim($request->request->get('email', ''));
            $password = $request->request->get('password', '');
            $passwordConfirm = $request->request->get('password_confirm', '');

            if (empty($fullName) || empty($email) || empty($password)) {
                $this->addFlash('error', 'Veuillez remplir tous les champs.');
                return $this->render('security/register.html.twig', [
                    'last_name' => $fullName,
                    'last_email' => $email,
                ]);
            }

            if ($password !== $passwordConfirm) {
                $this->addFlash('error', 'Les mots de passe ne correspondent pas.');
                return $this->render('security/register.html.twig', [
                    'last_name' => $fullName,
                    'last_email' => $email,
                ]);
            }

            if (strlen($password) < 6) {
                $this->addFlash('error', 'Le mot de passe doit contenir au moins 6 caractères.');
                return $this->render('security/register.html.twig', [
                    'last_name' => $fullName,
                    'last_email' => $email,
                ]);
            }

            // Check if user already exists
            $existingUser = $em->getRepository(User::class)->findOneBy(['email' => $email]);
            if ($existingUser) {
                $this->addFlash('error', 'Cet email est déjà utilisé.');
                return $this->render('security/register.html.twig', [
                    'last_name' => $fullName,
                    'last_email' => $email,
                ]);
            }

            $user = new User();
            $user->setFullName($fullName);
            $user->setEmail($email);
            $user->setPassword($hasher->hashPassword($user, $password));
            $user->setRoles(['ROLE_USER']);

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', 'Votre compte a été créé avec succès ! Connectez-vous dès maintenant.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig', [
            'last_name' => '',
            'last_email' => '',
        ]);
    }
}
