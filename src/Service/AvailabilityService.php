<?php

namespace App\Service;

use App\Entity\Availability;
use App\Entity\AvailabilityException;
use App\Entity\Reservation;
use App\Entity\TutorProfile;
use Doctrine\ORM\EntityManagerInterface;

final class AvailabilityService
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function isAvailable(
        TutorProfile $tutor,
        \DateTimeImmutable $start,
        int $durationMinutes,
        ?Reservation $ignore = null,
    ): bool {
        $end = $start->modify(sprintf('+%d minutes', $durationMinutes));
        $now = new \DateTimeImmutable();
        if ($durationMinutes < 1 || $start <= $now || $end <= $start
            || (int) $start->format('i') % 30 !== 0 || $start->format('s') !== '00') {
            return false;
        }

        $matchesSchedule = false;
        foreach ($tutor->getAvailabilities() as $availability) {
            if ($this->scheduleContains($availability, $start, $end)) {
                $matchesSchedule = true;
                break;
            }
        }

        foreach ($tutor->getExceptions() as $exception) {
            if ($exception->getExceptionType() === AvailabilityException::EXTRA
                && $exception->getStartAt() <= $start && $exception->getEndAt() >= $end) {
                $matchesSchedule = true;
            }
            if ($exception->getExceptionType() === AvailabilityException::BLOCK
                && $this->overlaps($start, $end, $exception->getStartAt(), $exception->getEndAt())) {
                return false;
            }
        }

        if (!$matchesSchedule) {
            return false;
        }

        $query = $this->entityManager->createQueryBuilder()
            ->select('r')
            ->from(Reservation::class, 'r')
            ->where('r.tutor = :tutor')
            ->andWhere('r.status IN (:statuses)')
            ->andWhere('r.startAt < :endAt')
            ->andWhere('r.endAt > :startAt')
            ->setParameter('tutor', $tutor)
            ->setParameter('statuses', Reservation::BLOCKING_STATUSES)
            ->setParameter('startAt', $start)
            ->setParameter('endAt', $end);

        if ($ignore?->getId() !== null) {
            $query->andWhere('r.id != :ignoreId')->setParameter('ignoreId', $ignore->getId());
        }

        return $query->getQuery()->getOneOrNullResult() === null;
    }

    /** @return list<\DateTimeImmutable> */
    public function availableSlots(TutorProfile $tutor, \DateTimeImmutable $day, int $durationMinutes, int $stepMinutes = 30): array
    {
        if ($durationMinutes < 1 || $stepMinutes < 1) {
            return [];
        }

        $date = $day->setTime(0, 0);
        $slots = [];
        $intervals = [];

        foreach ($tutor->getAvailabilities() as $availability) {
            if ($this->scheduleApplies($availability, $date)) {
                $intervals[] = [
                    $date->setTime((int) $availability->getStartTime()->format('H'), (int) $availability->getStartTime()->format('i')),
                    $date->setTime((int) $availability->getEndTime()->format('H'), (int) $availability->getEndTime()->format('i')),
                ];
            }
        }
        foreach ($tutor->getExceptions() as $exception) {
            if ($exception->getExceptionType() === AvailabilityException::EXTRA
                && $exception->getStartAt()->format('Y-m-d') === $date->format('Y-m-d')) {
                $intervals[] = [$exception->getStartAt(), $exception->getEndAt()];
            }
        }

        foreach ($intervals as [$from, $to]) {
            $minute = (int) $from->format('i');
            $adjustment = (30 - ($minute % 30)) % 30;
            $cursor = $from->setTime((int) $from->format('H'), $minute, 0)
                ->modify(sprintf('+%d minutes', $adjustment));
            while ($cursor->modify(sprintf('+%d minutes', $durationMinutes)) <= $to) {
                if ($this->isAvailable($tutor, $cursor, $durationMinutes)) {
                    $slots[$cursor->format('Y-m-d H:i')] = $cursor;
                }
                $cursor = $cursor->modify(sprintf('+%d minutes', $stepMinutes));
            }
        }

        return array_values($slots);
    }

    private function scheduleContains(Availability $availability, \DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        return $availability->isActive()
            && $availability->getDayOfWeek() === (int) $start->format('N')
            && $this->scheduleApplies($availability, $start)
            && $start->format('H:i') >= $availability->getStartTime()->format('H:i')
            && $end->format('H:i') <= $availability->getEndTime()->format('H:i');
    }

    private function scheduleApplies(Availability $availability, \DateTimeImmutable $day): bool
    {
        $from = $availability->getValidFrom();
        $to = $availability->getValidTo();

        return $availability->isActive()
            && $availability->getDayOfWeek() === (int) $day->format('N')
            && ($from === null || $day->format('Y-m-d') >= $from->format('Y-m-d'))
            && ($to === null || $day->format('Y-m-d') <= $to->format('Y-m-d'));
    }

    private function overlaps(\DateTimeImmutable $aStart, \DateTimeImmutable $aEnd, \DateTimeImmutable $bStart, \DateTimeImmutable $bEnd): bool
    {
        return $aStart < $bEnd && $aEnd > $bStart;
    }
}
