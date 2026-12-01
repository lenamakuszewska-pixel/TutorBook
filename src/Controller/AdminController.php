<?php

namespace App\Controller;

use App\Entity\EducationLevel;
use App\Entity\Payment;
use App\Entity\Reservation;
use App\Entity\Subject;
use App\Entity\TutorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'app_admin_')]
final class AdminController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        return $this->render('admin/index.html.twig', [
            'users' => $entityManager->getRepository(User::class)->findBy([], ['createdAt' => 'DESC']),
            'tutors' => $entityManager->getRepository(TutorProfile::class)->findBy(['verificationStatus' => TutorProfile::VERIFICATION_PENDING]),
            'subjects' => $entityManager->getRepository(Subject::class)->findBy([], ['name' => 'ASC']),
            'levels' => $entityManager->getRepository(EducationLevel::class)->findBy([], ['sortOrder' => 'ASC']),
            'reservationCount' => $entityManager->getRepository(Reservation::class)->count([]),
            'payments' => $entityManager->getRepository(Payment::class)->findBy(['status' => 'pending'], ['createdAt' => 'ASC']),
        ]);
    }

    #[Route('/users/{id<\d+>}/toggle', name: 'user_toggle', methods: ['POST'])]
    public function toggleUser(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'admin-user-'.$user->getId());
        $currentUser = $this->getUser();
        if ($currentUser instanceof User && $user->getId() === $currentUser->getId()) {
            $this->addFlash('error', 'Nie można dezaktywować własnego konta administratora.');
        } else {
            $user->setActive(!$user->isActive());
            $entityManager->flush();
            $this->addFlash('success', 'Status konta został zmieniony.');
        }

        return $this->redirectToRoute('app_admin_index');
    }

    #[Route('/tutors/{id<\d+>}/verify', name: 'tutor_verify', methods: ['POST'])]
    public function verifyTutor(TutorProfile $tutor, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'admin-tutor-'.$tutor->getId());
        $decision = $request->request->getString('decision');
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new BadRequestHttpException('Nieznana decyzja weryfikacyjna.');
        }
        $tutor->setVerificationStatus($decision === 'approve' ? TutorProfile::VERIFICATION_APPROVED : TutorProfile::VERIFICATION_REJECTED);
        $tutor->setPublic($decision === 'approve');
        $entityManager->flush();
        $this->addFlash('success', 'Weryfikacja profilu została zaktualizowana.');

        return $this->redirectToRoute('app_admin_index');
    }

    #[Route('/catalog', name: 'catalog', methods: ['POST'])]
    public function createCatalogItem(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'admin-catalog');
        $type = $request->request->getString('type');
        $name = trim($request->request->getString('name'));
        if ($name === '') {
            $this->addFlash('error', 'Nazwa nie może być pusta.');
            return $this->redirectToRoute('app_admin_index');
        }

        if ($type === 'subject') {
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: ''), '-'));
            if ($slug === '' || $entityManager->getRepository(Subject::class)->findOneBy(['slug' => $slug])) {
                $this->addFlash('error', 'Nie można utworzyć przedmiotu o tej nazwie.');
                return $this->redirectToRoute('app_admin_index');
            }
            $entityManager->persist((new Subject())->setName($name)->setSlug($slug));
        } elseif ($type === 'level') {
            $level = (new EducationLevel())
                ->setName($name)
                ->setSortOrder($request->request->getInt('sortOrder'));
            $entityManager->persist($level);
        } else {
            throw new BadRequestHttpException('Nieznany typ elementu katalogu.');
        }
        $entityManager->flush();
        $this->addFlash('success', 'Element katalogu został dodany.');

        return $this->redirectToRoute('app_admin_index');
    }

    #[Route('/payments/{id<\d+>}/mark-paid', name: 'payment_mark_paid', methods: ['POST'])]
    public function markPaymentPaid(Payment $payment, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'admin-payment-'.$payment->getId());
        if ($payment->getStatus() !== 'pending') {
            $this->addFlash('error', 'Ta płatność nie oczekuje na rozliczenie.');
        } else {
            $payment->markPaid();
            $entityManager->flush();
            $this->addFlash('success', 'Płatność oznaczono jako rozliczoną ręcznie.');
        }
        return $this->redirectToRoute('app_admin_index');
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }
    }
}
