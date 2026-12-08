<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Reservation;
use App\Entity\ReservationStatusHistory;
use App\Entity\RescheduleRequest;
use App\Entity\TutorOffer;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AvailabilityService $availability,
    ) {}

    public function book(TutorOffer $offer, User $student, \DateTimeImmutable $start, ?string $note = null): Reservation
    {
        $tutor = $offer->getTutor();
        $modeAvailable = $offer->getLessonMode() === 'online'
            ? $tutor->isOnlineAvailable()
            : $tutor->isOnsiteAvailable();
        if (!$offer->isActive() || !$tutor->isPublic()
            || $tutor->getVerificationStatus() !== \App\Entity\TutorProfile::VERIFICATION_APPROVED
            || !$tutor->getUser()->isActive() || !$student->isActive()
            || !$modeAvailable || $student->getId() === $tutor->getUser()->getId()) {
            throw new UnprocessableEntityHttpException('Ta oferta nie jest obecnie dostępna.');
        }

        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $this->entityManager->lock($offer->getTutor(), LockMode::PESSIMISTIC_WRITE);
            if (!$this->availability->isAvailable($offer->getTutor(), $start, $offer->getDurationMinutes())) {
                throw new ConflictHttpException('Wybrany termin nie jest już dostępny.');
            }

            $reservation = new Reservation($offer, $student, $start);
            $reservation->setStudentNote($note);
            $this->entityManager->persist($reservation);
            $this->entityManager->persist(new ReservationStatusHistory($reservation, null, Reservation::PENDING, $student));
            $this->notify($offer->getTutor()->getUser(), $reservation, 'reservation.created', 'Nowa prośba o lekcję', 'Otrzymano nową prośbę o rezerwację.');
            $this->entityManager->flush();
            $connection->commit();

            return $reservation;
        } catch (\Throwable $error) {
            $connection->rollBack();
            throw $error;
        }
    }

    public function changeStatus(Reservation $reservation, User $actor, string $newStatus, ?string $comment = null): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $this->entityManager->lock($reservation->getTutor(), LockMode::PESSIMISTIC_WRITE);
            $storedStatus = $this->lockReservationStatus($connection, $reservation);
            $reservation->setStatus($storedStatus);
            $isTutor = $reservation->getTutor()->getUser()->getId() === $actor->getId();
            $isStudent = $reservation->getStudent()->getId() === $actor->getId();
            $allowed = match ($newStatus) {
                Reservation::CONFIRMED, Reservation::REJECTED, Reservation::COMPLETED => $isTutor,
                Reservation::CANCELLED => $isTutor || $isStudent,
                default => false,
            };
            if (!$allowed) {
                throw new AccessDeniedHttpException('Nie masz uprawnień do zmiany tej rezerwacji.');
            }

            $validTransition = match ($newStatus) {
                Reservation::CONFIRMED, Reservation::REJECTED => $reservation->getStatus() === Reservation::PENDING,
                Reservation::CANCELLED => in_array($reservation->getStatus(), Reservation::BLOCKING_STATUSES, true),
                Reservation::COMPLETED => $reservation->getStatus() === Reservation::CONFIRMED
                    && $reservation->getEndAt() <= new \DateTimeImmutable(),
                default => false,
            };
            if (!$validTransition) {
                throw new ConflictHttpException('Ta zmiana statusu nie jest dozwolona.');
            }

            $oldStatus = $reservation->getStatus();
            $reservation->setStatus($newStatus);
            $this->entityManager->persist(new ReservationStatusHistory($reservation, $oldStatus, $newStatus, $actor, $comment));
            $recipient = $isTutor ? $reservation->getStudent() : $reservation->getTutor()->getUser();
            $this->notify($recipient, $reservation, 'reservation.'.$newStatus, 'Zmiana statusu lekcji', 'Status rezerwacji: '.$newStatus.'.');
            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $error) {
            $connection->rollBack();
            throw $error;
        }
    }

    public function proposeReschedule(Reservation $reservation, User $actor, \DateTimeImmutable $start, ?string $message): RescheduleRequest
    {
        if (!in_array($reservation->getStatus(), Reservation::BLOCKING_STATUSES, true)
            || !in_array($actor->getId(), [$reservation->getStudent()->getId(), $reservation->getTutor()->getUser()->getId()], true)) {
            throw new AccessDeniedHttpException('Nie możesz zmienić terminu tej rezerwacji.');
        }
        $end = $start->modify(sprintf('+%d minutes', $reservation->getDurationMinutes()));
        if (!$this->availability->isAvailable($reservation->getTutor(), $start, $reservation->getDurationMinutes(), $reservation)) {
            throw new ConflictHttpException('Proponowany termin nie jest dostępny.');
        }
        $proposal = new RescheduleRequest($reservation, $actor, $start, $end, $message);
        $this->entityManager->persist($proposal);
        $recipient = $actor->getId() === $reservation->getStudent()->getId()
            ? $reservation->getTutor()->getUser()
            : $reservation->getStudent();
        $this->notify($recipient, $reservation, 'reservation.reschedule', 'Propozycja zmiany terminu', 'Otrzymano propozycję zmiany terminu lekcji.');
        $this->entityManager->flush();

        return $proposal;
    }

    public function resolveReschedule(RescheduleRequest $proposal, User $actor, bool $accept): void
    {
        $reservation = $proposal->getReservation();
        if ($proposal->getStatus() !== RescheduleRequest::PENDING
            || in_array($actor->getId(), [$proposal->getRequestedBy()->getId()], true)
            || !in_array($actor->getId(), [$reservation->getStudent()->getId(), $reservation->getTutor()->getUser()->getId()], true)) {
            throw new AccessDeniedHttpException('Nie możesz rozpatrzyć tej propozycji.');
        }

        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $this->entityManager->lock($reservation->getTutor(), LockMode::PESSIMISTIC_WRITE);
            $storedReservationStatus = $this->lockReservationStatus($connection, $reservation);
            $reservation->setStatus($storedReservationStatus);
            if ($proposal->getId() === null) {
                throw new ConflictHttpException('Propozycja nie została jeszcze zapisana.');
            }
            $storedProposalStatus = $connection->fetchOne(
                'SELECT status FROM reschedule_request WHERE id = ?',
                [$proposal->getId()],
            );
            if ($storedProposalStatus !== RescheduleRequest::PENDING
                || !in_array($storedReservationStatus, Reservation::BLOCKING_STATUSES, true)) {
                throw new ConflictHttpException('Rezerwacja lub propozycja nie oczekuje już na rozpatrzenie.');
            }
            if ($accept) {
                if (!$this->availability->isAvailable($reservation->getTutor(), $proposal->getProposedStartAt(), $reservation->getDurationMinutes(), $reservation)) {
                    throw new ConflictHttpException('Proponowany termin nie jest już dostępny.');
                }
                $oldStatus = $reservation->getStatus();
                $reservation->reschedule($proposal->getProposedStartAt());
                $this->entityManager->persist(new ReservationStatusHistory($reservation, $oldStatus, $oldStatus, $actor, 'Zmiana terminu zaakceptowana.'));
            }
            $proposal->resolve($accept ? RescheduleRequest::ACCEPTED : RescheduleRequest::REJECTED);
            $this->notify($proposal->getRequestedBy(), $reservation, 'reservation.reschedule_resolved', 'Rozpatrzono zmianę terminu', $accept ? 'Propozycja została zaakceptowana.' : 'Propozycja została odrzucona.');
            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $error) {
            $connection->rollBack();
            throw $error;
        }
    }

    private function notify(User $user, Reservation $reservation, string $type, string $title, string $content): void
    {
        $this->entityManager->persist(new Notification($user, $type, $title, $content, $reservation));
    }

    private function lockReservationStatus(Connection $connection, Reservation $reservation): string
    {
        if ($reservation->getId() === null) {
            throw new ConflictHttpException('Rezerwacja nie została jeszcze zapisana.');
        }

        $status = $connection->fetchOne(
            'SELECT status FROM reservation WHERE id = ?',
            [$reservation->getId()],
        );
        if (!is_string($status)) {
            throw new ConflictHttpException('Nie znaleziono rezerwacji.');
        }

        return $status;
    }
}
