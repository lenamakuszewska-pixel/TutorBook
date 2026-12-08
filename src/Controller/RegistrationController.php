<?php

namespace App\Controller;

use App\Entity\TutorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $hasher): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('register', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
            }

            $email = mb_strtolower(trim($request->request->getString('email')));
            $firstName = trim($request->request->getString('firstName'));
            $lastName = trim($request->request->getString('lastName'));
            $password = $request->request->getString('password');
            $passwordConfirmation = $request->request->getString('passwordConfirmation');
            $role = $request->request->getString('accountType', 'student');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)
                || $firstName === '' || $lastName === ''
                || strlen($password) < 10 || !in_array($role, ['student', 'tutor'], true)) {
                $this->addFlash('error', 'Sprawdź dane. Hasło musi mieć co najmniej 10 znaków.');
                return $this->render('security/register.html.twig');
            }

            if ($password !== $passwordConfirmation) {
                $this->addFlash('error', 'Podane hasła nie są identyczne.');
                return $this->render('security/register.html.twig');
            }

            if ($entityManager->getRepository(User::class)->findOneBy(['email' => $email])) {
                $this->addFlash('error', 'Konto z tym adresem e-mail już istnieje.');
                return $this->render('security/register.html.twig');
            }

            $user = (new User())
                ->setEmail($email)
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setActive(true)
                ->setPhone($request->request->getString('phone') ?: null);
            if ($role === 'tutor') {
                $user->setRoles(['ROLE_USER', 'ROLE_TUTOR']);
                new TutorProfile($user);
            }
            $user->setPassword($hasher->hashPassword($user, $password));
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', $role === 'tutor'
                ? 'Konto utworzone i aktywne. Możesz się zalogować; profil będzie widoczny po uzupełnieniu danych i dodaniu aktywnej oferty.'
                : 'Konto utworzone i aktywne. Możesz się zalogować.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig');
    }
}
