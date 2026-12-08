<?php

namespace App\Tests\Command;

use App\Command\SeedDemoCommand;
use App\Entity\Availability;
use App\Entity\Reservation;
use App\Entity\Subject;
use App\Entity\TutorOffer;
use App\Entity\TutorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedDemoCommandTest extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testDemoSeedCreatesTheExpectedDatasetAndIsIdempotent(): void
    {
        $command = static::getContainer()->get(SeedDemoCommand::class);
        $tester = new CommandTester($command);

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSeededDataset();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSeededDataset();
    }

    private function assertSeededDataset(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $users = $entityManager->getRepository(User::class)->findAll();
        $tutorCount = 0;
        $studentCount = 0;
        foreach ($users as $user) {
            if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
                continue;
            }
            if (in_array('ROLE_TUTOR', $user->getRoles(), true)) {
                ++$tutorCount;
            } else {
                ++$studentCount;
            }
        }

        $profiles = $entityManager->getRepository(TutorProfile::class)->findAll();
        self::assertCount(15, $profiles);
        foreach ($profiles as $profile) {
            self::assertSame(TutorProfile::VERIFICATION_APPROVED, $profile->getVerificationStatus());
            self::assertTrue($profile->isPublic());
        }
        self::assertSame(15, $tutorCount);
        self::assertSame(15, $studentCount);
        self::assertCount(10, $entityManager->getRepository(Subject::class)->findAll());
        self::assertCount(45, $entityManager->getRepository(Availability::class)->findAll());
        self::assertCount(30, $entityManager->getRepository(TutorOffer::class)->findAll());
        self::assertCount(30, $entityManager->getRepository(Reservation::class)->findAll());

        $admin = $entityManager->getRepository(User::class)->findOneBy(['email' => 'admin@tutor.com']);
        self::assertInstanceOf(User::class, $admin);
        self::assertContains('ROLE_ADMIN', $admin->getRoles());

        foreach ($entityManager->getRepository(TutorOffer::class)->findAll() as $offer) {
            self::assertGreaterThanOrEqual(50, (float) $offer->getPrice());
            self::assertLessThanOrEqual(120, (float) $offer->getPrice());
        }
    }
}
