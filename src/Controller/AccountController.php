<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AccountController extends AbstractController
{
    #[Route('/account', name: 'app_account', methods: ['GET', 'POST'])]
    public function edit(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $hasher): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('account-profile', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
            }
            $firstName = trim($request->request->getString('firstName'));
            $lastName = trim($request->request->getString('lastName'));
            $email = mb_strtolower(trim($request->request->getString('email')));
            $existing = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
            if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || ($existing && $existing->getId() !== $user->getId())) {
                $this->addFlash('error', 'Sprawdź imię, nazwisko i unikalny adres e-mail.');
            } else {
                $user->setFirstName($firstName)
                    ->setLastName($lastName)
                    ->setEmail($email)
                    ->setPhone($request->request->getString('phone') ?: null);
                $currentPassword = $request->request->getString('currentPassword');
                $newPassword = $request->request->getString('newPassword');
                if ($newPassword !== '') {
                    if (!$hasher->isPasswordValid($user, $currentPassword) || strlen($newPassword) < 10) {
                        $this->addFlash('error', 'Do zmiany hasła podaj poprawne obecne hasło i nowe o długości co najmniej 10 znaków.');
                        return $this->render('account/edit.html.twig', ['account' => $user]);
                    }
                    $user->setPassword($hasher->hashPassword($user, $newPassword));
                }
                $entityManager->flush();
                $this->addFlash('success', 'Dane konta zostały zapisane.');
                return $this->redirectToRoute('app_account');
            }
        }

        return $this->render('account/edit.html.twig', ['account' => $user]);
    }
}
