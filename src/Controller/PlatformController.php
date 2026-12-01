<?php

namespace App\Controller;

use App\Entity\Payment;
use App\Entity\RecurringBooking;
use App\Entity\Reservation;
use App\Entity\User;
use App\Service\AvailabilityService;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class PlatformController extends AbstractController
{
    #[Route('/recurring', name: 'app_recurring', methods: ['GET', 'POST'])]
    public function recurring(
        Request $request,
        EntityManagerInterface $entityManager,
        AvailabilityService $availability,
        ReservationService $reservationService,
    ): Response {
        $user = $this->requireUser();
        if ($request->isMethod('POST')) {
            $this->validateCsrf($request, 'recurring');
            $offerId = $request->request->getInt('offer');
            $offer = $entityManager->getRepository(\App\Entity\TutorOffer::class)->find($offerId);
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->request->getString('startDate'));
            $time = \DateTimeImmutable::createFromFormat('!H:i', $request->request->getString('startTime'));
            $weeks = $request->request->getInt('weeks');
            if (!$offer || !$date || !$time || $weeks < 1 || $weeks > 12) {
                $this->addFlash('error', 'Wybierz ofertę, poprawny termin początkowy i od 1 do 12 tygodni.');
            } else {
                $firstStart = $date->setTime((int) $time->format('H'), (int) $time->format('i'));
                $dates = [];
                for ($week = 0; $week < $weeks; ++$week) {
                    $dates[] = $firstStart->modify(sprintf('+%d weeks', $week));
                }
                foreach ($dates as $start) {
                    if (!$availability->isAvailable($offer->getTutor(), $start, $offer->getDurationMinutes())) {
                        $this->addFlash('error', 'Co najmniej jeden z powtarzanych terminów jest niedostępny. Nie utworzono cyklu.');
                        return $this->redirectToRoute('app_recurring');
                    }
                }

                $cycle = new RecurringBooking($offer, $user, (int) $firstStart->format('N'), $time, $date);
                $cycle->setEndDate($dates[array_key_last($dates)]->setTime(0, 0));
                $connection = $entityManager->getConnection();
                $connection->beginTransaction();
                try {
                    $entityManager->persist($cycle);
                    $entityManager->flush();
                    foreach ($dates as $start) {
                        $booking = $reservationService->book($offer, $user, $start);
                        $booking->setRecurringBooking($cycle);
                    }
                    $entityManager->flush();
                    $connection->commit();
                    $this->addFlash('success', sprintf('Utworzono cykl %d cotygodniowych próśb o rezerwację.', count($dates)));
                    return $this->redirectToRoute('app_reservations');
                } catch (ConflictHttpException $error) {
                    $connection->rollBack();
                    $entityManager->clear();
                    $this->addFlash('error', 'Nie udało się utworzyć cyklu: '.$error->getMessage());
                } catch (\Throwable $error) {
                    $connection->rollBack();
                    throw $error;
                }
            }
        }

        $offers = $entityManager->createQueryBuilder()
            ->select('offer', 'tutor', 'owner')
            ->from(\App\Entity\TutorOffer::class, 'offer')
            ->join('offer.tutor', 'tutor')
            ->join('tutor.user', 'owner')
            ->where('offer.active = true')
            ->andWhere('tutor.public = true')
            ->andWhere('tutor.verificationStatus = :approved')
            ->andWhere('owner.active = true')
            ->andWhere('((offer.lessonMode = :online AND tutor.onlineAvailable = true) OR (offer.lessonMode = :onsite AND tutor.onsiteAvailable = true))')
            ->setParameter('online', 'online')
            ->setParameter('onsite', 'onsite')
            ->setParameter('approved', \App\Entity\TutorProfile::VERIFICATION_APPROVED)
            ->getQuery()
            ->getResult();
        $cycles = $entityManager->getRepository(RecurringBooking::class)->findBy(['student' => $user], ['createdAt' => 'DESC']);
        return $this->render('platform/recurring.html.twig', ['offers' => $offers, 'cycles' => $cycles]);
    }

    #[Route('/recurring/{id<\d+>}/cancel', name: 'app_recurring_cancel', methods: ['POST'])]
    public function cancelRecurring(RecurringBooking $booking, Request $request, EntityManagerInterface $entityManager, ReservationService $service): Response
    {
        $this->validateCsrf($request, 'recurring-cancel-'.$booking->getId());
        $user = $this->requireUser();
        if ($booking->getStudent()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }
        if ($booking->getStatus() === 'active') {
            $booking->setStatus('cancelled');
            foreach ($booking->getReservations() as $reservation) {
                if (in_array($reservation->getStatus(), Reservation::BLOCKING_STATUSES, true)) {
                    $service->changeStatus($reservation, $user, Reservation::CANCELLED);
                }
            }
            $entityManager->flush();
        }
        $this->addFlash('success', 'Cykl został anulowany; potwierdzone lekcje również zostały odwołane.');
        return $this->redirectToRoute('app_recurring');
    }

    #[Route('/payments/{id<\d+>}/start', name: 'app_payment_start', methods: ['POST'])]
    public function startPayment(Reservation $reservation, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'payment-'.$reservation->getId());
        $user = $this->requireUser();
        if ($reservation->getStudent()->getId() !== $user->getId()
            || !in_array($reservation->getStatus(), [Reservation::CONFIRMED, Reservation::COMPLETED], true)) {
            throw $this->createAccessDeniedException('Nie można utworzyć płatności dla tej lekcji.');
        }
        $existing = $entityManager->getRepository(Payment::class)->findOneBy(['reservation' => $reservation]);
        if (!$existing) {
            $entityManager->persist(new Payment($reservation, $user, $reservation->getPrice()));
            $entityManager->flush();
        }
        $this->addFlash('info', 'Zapisano należność. Płatności online nie są jeszcze podłączone.');

        return $this->redirectToRoute('app_reservations');
    }

    #[Route('/calendar.ics', name: 'app_calendar_ics', methods: ['GET'])]
    public function calendar(EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $reservations = $entityManager->createQueryBuilder()
            ->select('r', 'tutor', 'owner', 'student', 'offer', 'subject')
            ->from(Reservation::class, 'r')
            ->join('r.tutor', 'tutor')
            ->join('tutor.user', 'owner')
            ->join('r.student', 'student')
            ->join('r.offer', 'offer')
            ->join('offer.subject', 'subject')
            ->where('(r.student = :user OR owner = :user)')
            ->andWhere('r.status IN (:statuses)')
            ->andWhere('r.endAt >= :now')
            ->setParameter('user', $user)
            ->setParameter('statuses', [Reservation::CONFIRMED, Reservation::COMPLETED])
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('r.startAt', 'ASC')
            ->getQuery()
            ->getResult();

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//TutorBook//PL', 'CALSCALE:GREGORIAN'];
        foreach ($reservations as $reservation) {
            $title = $this->escapeIcs($reservation->getOffer()->getSubject()->getName().' - '.$reservation->getTutor()->getDisplayName());
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:reservation-'.$reservation->getId().'@tutorbook';
            $lines[] = 'DTSTAMP:'.gmdate('Ymd\THis\Z');
            $lines[] = 'DTSTART:'.$reservation->getStartAt()->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z');
            $lines[] = 'DTEND:'.$reservation->getEndAt()->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z');
            $lines[] = 'SUMMARY:'.$title;
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return new Response(implode("\r\n", $lines)."\r\n", Response::HTTP_OK, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="tutorbook.ics"',
        ]);
    }

    #[Route('/reports', name: 'app_reports', methods: ['GET'])]
    public function reports(EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $query = $entityManager->createQueryBuilder()
            ->select('r', 'offer', 'subject', 'tutor', 'owner')
            ->from(Reservation::class, 'r')
            ->join('r.offer', 'offer')
            ->join('offer.subject', 'subject')
            ->join('r.tutor', 'tutor')
            ->join('tutor.user', 'owner')
            ->where('r.student = :user OR owner = :user')
            ->setParameter('user', $user)
            ->orderBy('r.startAt', 'DESC');
        $reservations = $query->getQuery()->getResult();
        $stats = [
            'spentCompleted' => 0.0,
            'spentReserved' => 0.0,
            'earnedCompleted' => 0.0,
            'earnedReserved' => 0.0,
            'completed' => 0,
        ];
        $monthly = [];
        foreach ($reservations as $reservation) {
            $amount = (float) $reservation->getPrice();
            $isCompleted = $reservation->getStatus() === Reservation::COMPLETED;
            $isReserved = in_array($reservation->getStatus(), Reservation::BLOCKING_STATUSES, true);
            if ($isCompleted) {
                ++$stats['completed'];
            }
            if ($reservation->getStudent()->getId() === $user->getId()) {
                if ($isCompleted) {
                    $stats['spentCompleted'] += $amount;
                } elseif ($isReserved) {
                    $stats['spentReserved'] += $amount;
                }
            }
            if ($reservation->getTutor()->getUser()->getId() === $user->getId()) {
                if ($isCompleted) {
                    $stats['earnedCompleted'] += $amount;
                } elseif ($isReserved) {
                    $stats['earnedReserved'] += $amount;
                }
            }
            if ($isCompleted || $isReserved) {
                $month = $reservation->getStartAt()->format('Y-m');
                $monthly[$month] ??= ['spent' => 0.0, 'earned' => 0.0, 'completed' => 0];
                if ($isCompleted) {
                    ++$monthly[$month]['completed'];
                }
                if ($reservation->getStudent()->getId() === $user->getId()) {
                    $monthly[$month]['spent'] += $amount;
                }
                if ($reservation->getTutor()->getUser()->getId() === $user->getId()) {
                    $monthly[$month]['earned'] += $amount;
                }
            }
        }

        krsort($monthly);
        return $this->render('platform/reports.html.twig', ['stats' => $stats, 'monthly' => $monthly, 'reservations' => $reservations]);
    }

    private function escapeIcs(string $value): string
    {
        return str_replace(["\\", ';', ',', "\n", "\r"], ["\\\\", '\;', '\,', '\\n', ''], $value);
    }

    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        return $user;
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }
    }
}
