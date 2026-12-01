<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testHomepageRendersTutorBookContent(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nauka, która w końcu');
        self::assertSelectorTextContains('#przedmioty', 'Matematyka');
        self::assertSelectorTextContains('#jak-to-dziala', 'Zarezerwuj lekcję');
    }

    public function testSubjectSearchFiltersExampleTutorProfiles(): void
    {
        $client = static::createClient();
        $client->request('GET', '/?subject=matematyka');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#korepetytorzy', 'Maja Nowak');
        self::assertSelectorTextNotContains('#korepetytorzy', 'Adam Zieliński');
    }

    public function testLessonModeCanBeCombinedWithSubjectSearch(): void
    {
        $client = static::createClient();
        $client->request('GET', '/?subject=fizyka&mode=online');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#korepetytorzy', 'Nie znaleźliśmy przykładowych profili');
    }
}
