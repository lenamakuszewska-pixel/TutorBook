<?php

namespace App\Tests\Controller;

use App\Entity\Subject;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\AbstractBrowser;

final class HomeControllerTest extends WebTestCase
{
    private AbstractBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $entityManager->persist((new Subject())->setName('Matematyka')->setSlug('matematyka'));
        $entityManager->persist((new Subject())->setName('Fizyka')->setSlug('fizyka'));
        $entityManager->flush();
    }

    public function testHomepageShowsLiveCatalogAndNoDemoTutors(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nauka, która w końcu');
        self::assertSelectorTextContains('#przedmioty', 'Matematyka');
        self::assertSelectorTextContains('#korepetytorzy', 'Nie znaleźliśmy ofert');
        self::assertSelectorTextNotContains('#korepetytorzy', 'Maja Nowak');
    }

    public function testSearchFiltersOffersBySubjectAndMode(): void
    {
        $this->client->request('GET', '/?subject=fizyka&mode=online&maxPrice=90');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="subject"] option[value="fizyka"][selected]');
        self::assertSelectorExists('select[name="mode"] option[value="online"][selected]');
        self::assertSelectorTextContains('#korepetytorzy', 'Nie znaleźliśmy ofert');
    }
}
