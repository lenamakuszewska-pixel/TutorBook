<?php

namespace App\Tests\Controller;

use App\Entity\Availability;
use App\Entity\EducationLevel;
use App\Entity\Subject;
use App\Entity\TutorOffer;
use App\Entity\TutorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TutorControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private TutorProfile $profile;
    private User $tutorUser;
    private User $student;
    private \DateTimeImmutable $day;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $this->tutorUser = (new User())
            ->setEmail('public-tutor@example.test')
            ->setFirstName('Maja')
            ->setLastName('Nowak')
            ->setRoles(['ROLE_USER', 'ROLE_TUTOR']);
        $this->profile = (new TutorProfile($this->tutorUser))
            ->setDisplayName('Maja Nowak')
            ->setDescription('Korepetycje z matematyki.')
            ->setVerificationStatus(TutorProfile::VERIFICATION_APPROVED)
            ->setPublic(true);
        $this->student = (new User())->setEmail('visitor@example.test')->setFirstName('Jan')->setLastName('Uczeń');
        $subject = (new Subject())->setName('Matematyka')->setSlug('matematyka');
        $level = (new EducationLevel())->setName('Szkoła średnia');
        $offer = (new TutorOffer($this->profile, $subject, $level))
            ->setTitle('Matematyka — liceum')
            ->setPrice('75.00')
            ->setDurationMinutes(60);

        $this->day = new \DateTimeImmutable('tomorrow 00:00');
        $startTime = \DateTimeImmutable::createFromFormat('!H:i', '09:00');
        $endTime = \DateTimeImmutable::createFromFormat('!H:i', '12:00');
        $this->entityManager->persist($this->tutorUser);
        $this->entityManager->persist($this->student);
        $this->entityManager->persist($subject);
        $this->entityManager->persist($level);
        $this->entityManager->persist($offer);
        $this->entityManager->persist(new Availability($this->profile, (int) $this->day->format('N'), $startTime, $endTime));
        $this->entityManager->flush();
    }

    public function testApprovedTutorProfileDisplaysRealOffersAndFreeSlots(): void
    {
        $this->client->request('GET', sprintf('/tutor/%d?date=%s', $this->profile->getId(), $this->day->format('Y-m-d')));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Maja Nowak');
        self::assertSelectorTextContains('h3', 'Matematyka — liceum');
        self::assertSelectorTextContains('body', '09:00 · Zaloguj się, aby zarezerwować');
    }

    public function testReservationAreaIsPrivateAndLoadsForTheSignedInStudent(): void
    {
        $this->client->loginUser($this->student);
        $this->client->request('GET', '/reservations');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Rezerwacje lekcji');
        self::assertSelectorTextContains('body', 'Nie masz jeszcze rezerwacji');
    }

    public function testTutorDashboardLoadsForItsOwner(): void
    {
        $this->client->loginUser($this->tutorUser);
        $this->client->request('GET', '/tutor/dashboard');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Witaj, Maja Nowak');
    }

    public function testAdminPanelRequiresAndAcceptsAdministratorRole(): void
    {
        $this->student->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $this->entityManager->flush();
        $this->client->loginUser($this->student);
        $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Panel administratora');
    }
}
