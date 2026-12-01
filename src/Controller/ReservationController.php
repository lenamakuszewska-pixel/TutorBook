<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\RescheduleRequest;
use App\Entity\Review;
use App\Entity\TutorOffer;
use App\Entity\User;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ReservationController extends AbstractController
{
    #[Route('/reservations', name: 'app_reservations', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $reservations = $entityManager->createQueryBuilder()
            ->select('r', 'offer', 'subject', 'student', 'tutor', 'owner')
            ->from(Reservation::class, 'r')
            ->join('r.offer', 'offer')
            ->join('offer.subject', 'subject')
            ->join('r.student', 'student')
            ->join('r.tutor', 'tutor')
            ->join('tutor.user', 'owner')
            ->where('r.student = :user OR owner = :user')
            ->setParameter('user', $user)
            ->orderBy('r.startAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('reservation/index.html.twig', ['reservations' => $reservations]);
    }

    #[Route('/reservations/book/{offerId<\d+>}', name: 'app_reservation_book', methods: ['POST'])]
    public function book(int $offerId, Request $request, EntityManagerInterface $entityManager, ReservationService $reservations): Response
    {
        $this->validateCsrf($request, 'book-'.$offerId);
        $user = $this->getUser();
        $offer = $entityManager->getRepository(TutorOffer::class)->find($offerId);
        if (!$user instanceof User || !$offer) {
            throw $this->createNotFoundException();
        }
        $start = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $request->request->getString('startAt'));
        if (!$start) {
            $this->addFlash('error', 'Podaj poprawny termin lekcji.');
            return $this->redirectToRoute('app_tutor_show', ['id' => $offer->getTutor()->getId()]);
        }

        try {
            $booking = $reservations->book($offer, $user, $start, $request->request->getString('studentNote') ?: null);
            $this->addFlash('success', 'Prośba o rezerwację została wysłana korepetytorowi.');
            return $this->redirectToRoute('app_reservations');
        } catch (ConflictHttpException|UnprocessableEntityHttpException $error) {
            $this->addFlash('error', $error->getMessage());
            return $this->redirectToRoute('app_tutor_show', ['id' => $offer->getTutor()->getId()]);
        }
    }

    #[Route('/reservations/{id<\d+>}/status/{status}', name: 'app_reservation_status', methods: ['POST'])]
    public function status(Reservation $reservation, string $status, Request $request, ReservationService $service): Response
    {
        $this->validateCsrf($request, 'reservation-'.$reservation->getId());
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        try {
            $service->changeStatus($reservation, $user, $status, $request->request->getString('comment') ?: null);
            $this->addFlash('success', 'Status rezerwacji został zaktualizowany.');
        } catch (ConflictHttpException $error) {
            $this->addFlash('error', $error->getMessage());
        }

        return $this->redirectToRoute('app_reservations');
    }

    #[Route('/reservations/{id<\d+>}/reschedule', name: 'app_reservation_reschedule', methods: ['POST'])]
    public function propose(Reservation $reservation, Request $request, ReservationService $service): Response
    {
        $this->validateCsrf($request, 'reschedule-'.$reservation->getId());
        $user = $this->getUser();
        $start = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $request->request->getString('startAt'));
        if (!$user instanceof User || !$start) {
            $this->addFlash('error', 'Podaj prawidłowy termin zmiany.');
            return $this->redirectToRoute('app_reservations');
        }
        try {
            $service->proposeReschedule($reservation, $user, $start, $request->request->getString('message') ?: null);
            $this->addFlash('success', 'Propozycja zmiany terminu została wysłana.');
        } catch (ConflictHttpException $error) {
            $this->addFlash('error', $error->getMessage());
        }

        return $this->redirectToRoute('app_reservations');
    }

    #[Route('/reschedule/{id<\d+>}/resolve', name: 'app_reschedule_resolve', methods: ['POST'])]
    public function resolve(RescheduleRequest $proposal, Request $request, ReservationService $service): Response
    {
        $this->validateCsrf($request, 'reschedule-resolve-'.$proposal->getId());
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        try {
            $service->resolveReschedule($proposal, $user, $request->request->getString('decision') === 'accept');
            $this->addFlash('success', 'Propozycja została rozpatrzona.');
        } catch (ConflictHttpException $error) {
            $this->addFlash('error', $error->getMessage());
        }

        return $this->redirectToRoute('app_reservations');
    }

    #[Route('/reviews/{id<\d+>}', name: 'app_review_create', methods: ['POST'])]
    public function review(Reservation $reservation, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'review-'.$reservation->getId());
        $user = $this->getUser();
        $rating = $request->request->getInt('rating');
        if (!$user instanceof User || $reservation->getStudent()->getId() !== $user->getId()
            || $reservation->getStatus() !== Reservation::COMPLETED || $rating < 1 || $rating > 5
            || $entityManager->getRepository(Review::class)->findOneBy(['reservation' => $reservation])) {
            throw $this->createAccessDeniedException('Nie można dodać tej opinii.');
        }

        $entityManager->persist(new Review($reservation, $user, $rating, $request->request->getString('comment') ?: null));
        $entityManager->flush();
        $this->addFlash('success', 'Dziękujemy za opinię.');

        return $this->redirectToRoute('app_reservations');
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }
    }
}
