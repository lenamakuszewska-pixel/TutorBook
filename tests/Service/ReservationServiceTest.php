<?php

namespace App\Tests\Service;

use App\Entity\Availability;
use App\Entity\AvailabilityException;
use App\Entity\EducationLevel;
use App\Entity\Reservation;
use App\Entity\Subject;
use App\Entity\TutorOffer;
use App\Entity\TutorProfile;
use App\Entity\User;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ReservationServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private ReservationService $reservations;
    private TutorOffer $offer;
    private User $student;
    private \DateTimeImmutable $start;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
        $this->reservations = static::getContainer()->get(ReservationService::class);

        $tutorUser = (new User())->setEmail('tutor@example.test')->setFirstName('Ala')->setLastName('Tutor');
        $profile = (new TutorProfile($tutorUser))
            ->setDescription('Doświadczona korepetytorka.')
            ->setVerificationStatus(TutorProfile::VERIFICATION_APPROVED)
            ->setPublic(true);
        $this->student = (new User())->setEmail('student@example.test')->setFirstName('Jan')->setLastName('Uczeń');
        $subject = (new Subject())->setName('Matematyka')->setSlug('matematyka');
        $level = (new EducationLevel())->setName('Liceum');
        $this->offer = (new TutorOffer($profile, $subject, $level))
            ->setTitle('Matematyka dla liceum')
            ->setPrice('80.00')
            ->setDurationMinutes(60);

        $this->start = new \DateTimeImmutable('tomorrow 10:00');
        while ((int) $this->start->format('N') !== 1) {
            $this->start = $this->start->modify('+1 day');
        }
        $this->start = $this->start->setTime(10, 0);
        $availability = new Availability(
            $profile,
            (int) $this->start->format('N'),
            new \DateTimeImmutable('1970-01-01 09:00'),
            new \DateTimeImmutable('1970-01-01 13:00'),
        );

        $this->entityManager->persist($tutorUser);
        $this->entityManager->persist($this->student);
        $this->entityManager->persist($subject);
        $this->entityManager->persist($level);
        $this->entityManager->persist($availability);
        $this->entityManager->persist($this->offer);
        $this->entityManager->flush();
    }

    public function testPendingReservationBlocksOverlappingSlotButAllowsBackToBackLesson(): void
    {
        $this->reservations->book($this->offer, $this->student, $this->start);

        try {
            $this->reservations->book($this->offer, $this->student, $this->start->modify('+30 minutes'));
            self::fail('An overlapping booking should be rejected.');
        } catch (ConflictHttpException) {
            self::assertTrue(true);
        }

        $nextSlot = $this->start->modify('+60 minutes');
        $secondBooking = $this->reservations->book($this->offer, $this->student, $nextSlot);
        self::assertSame($nextSlot, $secondBooking->getStartAt());
    }

    public function testBookingRejectsPastAndOutOfScheduleTimes(): void
    {
        foreach ([new \DateTimeImmutable('yesterday 10:00'), $this->start->setTime(14, 0)] as $invalidStart) {
            try {
                $this->reservations->book($this->offer, $this->student, $invalidStart);
                self::fail('Unavailable lesson times must not be booked.');
            } catch (ConflictHttpException) {
                self::assertTrue(true);
            }
        }
    }

    public function testAvailabilityExceptionBlocksAnOtherwiseFreeSlot(): void
    {
        $profile = $this->offer->getTutor();
        $this->entityManager->persist(new AvailabilityException(
            $profile,
            $this->start->modify('+30 minutes'),
            $this->start->modify('+90 minutes'),
            AvailabilityException::BLOCK,
        ));
        $this->entityManager->flush();

        try {
            $this->reservations->book($this->offer, $this->student, $this->start);
            self::fail('A blocked time must not be bookable.');
        } catch (ConflictHttpException) {
            self::assertTrue(true);
        }
    }

    public function testReservationKeepsTheOfferPriceAndDurationAtBookingTime(): void
    {
        $booking = $this->reservations->book($this->offer, $this->student, $this->start);
        $this->offer->setPrice('120.00')->setDurationMinutes(90);
        $this->entityManager->flush();

        self::assertSame('80.00', $booking->getPrice());
        self::assertSame(60, $booking->getDurationMinutes());
        self::assertEquals($this->start->modify('+60 minutes'), $booking->getEndAt());
    }

    public function testTutorCanConfirmReservationWithoutRefreshLockError(): void
    {
        $booking = $this->reservations->book($this->offer, $this->student, $this->start);
        $tutor = $this->offer->getTutor()->getUser();

        $this->reservations->changeStatus($booking, $tutor, Reservation::CONFIRMED);

        self::assertSame(Reservation::CONFIRMED, $booking->getStatus());
    }
}
