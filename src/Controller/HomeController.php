<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $subjects = [
            ['name' => 'Matematyka', 'slug' => 'matematyka', 'symbol' => 'M'],
            ['name' => 'Język angielski', 'slug' => 'angielski', 'symbol' => 'A'],
            ['name' => 'Fizyka', 'slug' => 'fizyka', 'symbol' => 'F'],
            ['name' => 'Chemia', 'slug' => 'chemia', 'symbol' => 'C'],
            ['name' => 'Informatyka', 'slug' => 'informatyka', 'symbol' => 'I'],
        ];

        $tutors = [
            [
                'name' => 'Maja Nowak',
                'subject' => 'Matematyka',
                'subjectSlug' => 'matematyka',
                'lessonModes' => ['online'],
                'modeLabel' => 'Online',
                'level' => 'Szkoła średnia',
                'initials' => 'MN',
                'avatarClass' => '',
                'rating' => '4.9',
                'reviews' => 28,
                'price' => 70,
                'description' => 'Spokojnie rozkładamy trudne tematy na proste kroki.',
            ],
            [
                'name' => 'Adam Zieliński',
                'subject' => 'Język angielski',
                'subjectSlug' => 'angielski',
                'lessonModes' => ['online', 'stacjonarnie'],
                'modeLabel' => 'Online i stacjonarnie',
                'level' => 'Każdy poziom',
                'initials' => 'AZ',
                'avatarClass' => 'avatar-peach',
                'rating' => '5.0',
                'reviews' => 19,
                'price' => 85,
                'description' => 'Swobodna rozmowa i praktyczny angielski na co dzień.',
            ],
            [
                'name' => 'Ola Wiśniewska',
                'subject' => 'Fizyka',
                'subjectSlug' => 'fizyka',
                'lessonModes' => ['stacjonarnie'],
                'modeLabel' => 'Stacjonarnie',
                'level' => 'Szkoła średnia',
                'initials' => 'OW',
                'avatarClass' => 'avatar-blue',
                'rating' => '4.8',
                'reviews' => 16,
                'price' => 75,
                'description' => 'Fizyka staje się prostsza, gdy wiesz, jak ją zobaczyć.',
            ],
        ];

        $selectedSubject = $request->query->getString('subject');
        if (!in_array($selectedSubject, array_column($subjects, 'slug'), true)) {
            $selectedSubject = '';
        }
        $subjectNames = array_column($subjects, 'name', 'slug');

        $selectedMode = $request->query->getString('mode');
        if (!in_array($selectedMode, ['online', 'stacjonarnie'], true)) {
            $selectedMode = '';
        }

        $filteredTutors = array_values(array_filter(
            $tutors,
            static fn (array $tutor): bool => ($selectedSubject === '' || $tutor['subjectSlug'] === $selectedSubject)
                && ($selectedMode === '' || in_array($selectedMode, $tutor['lessonModes'], true)),
        ));

        return $this->render('home/index.html.twig', [
            'subjects' => $subjects,
            'tutors' => $filteredTutors,
            'selectedSubject' => $selectedSubject,
            'selectedSubjectName' => $subjectNames[$selectedSubject] ?? '',
            'selectedMode' => $selectedMode,
        ]);
    }
}
