<?php

namespace App\Tests\Controller;

use App\Entity\TutorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RegistrationControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testStudentCanRegisterAndPasswordIsHashed(): void
    {
        $client = $this->client;
        $crawler = $client->request('GET', '/register');
        $token = $crawler->filter('input[name="_token"]')->attr('value');
        $client->submit($crawler->selectButton('Utwórz konto')->form(), [
            '_token' => $token,
            'firstName' => 'Jan',
            'lastName' => 'Uczeń',
            'email' => 'jan@example.test',
            'phone' => '',
            'accountType' => 'student',
            'password' => 'strong-password-123',
            'passwordConfirmation' => 'strong-password-123',
        ]);

        self::assertResponseRedirects('/login');
        $user = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(User::class)->findOneBy(['email' => 'jan@example.test']);
        self::assertInstanceOf(User::class, $user);
        self::assertNotSame('strong-password-123', $user->getPassword());
        self::assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testTutorRegistrationCreatesAnUnpublishedPendingProfile(): void
    {
        $client = $this->client;
        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Utwórz konto')->form();
        $client->submit($form, [
            '_token' => $form->getValues()['_token'],
            'firstName' => 'Ola',
            'lastName' => 'Tutor',
            'email' => 'ola@example.test',
            'phone' => '',
            'accountType' => 'tutor',
            'password' => 'strong-password-456',
            'passwordConfirmation' => 'strong-password-456',
        ]);

        self::assertResponseRedirects('/login');
        $profile = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(TutorProfile::class)->findOneBy([]);
        self::assertInstanceOf(TutorProfile::class, $profile);
        self::assertSame(TutorProfile::VERIFICATION_PENDING, $profile->getVerificationStatus());
        self::assertFalse($profile->isPublic());
        self::assertContains('ROLE_TUTOR', $profile->getUser()->getRoles());
    }

    public function testRegistrationRejectsMismatchedPasswords(): void
    {
        $client = $this->client;
        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Utwórz konto')->form();
        $client->submit($form, [
            '_token' => $form->getValues()['_token'],
            'firstName' => 'Jan',
            'lastName' => 'Uczeń',
            'email' => 'mismatch@example.test',
            'phone' => '',
            'accountType' => 'student',
            'password' => 'strong-password-123',
            'passwordConfirmation' => 'different-password-456',
        ]);

        self::assertResponseIsSuccessful();
        self::assertNull(static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(User::class)->findOneBy(['email' => 'mismatch@example.test']));
    }
}
