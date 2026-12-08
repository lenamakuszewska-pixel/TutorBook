<?php

namespace App\Command;

use App\Entity\Availability;
use App\Entity\EducationLevel;
use App\Entity\Reservation;
use App\Entity\Subject;
use App\Entity\TutorOffer;
use App\Entity\TutorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(name: 'app:demo:seed', description: 'Tworzy przykładowe konta, oferty i rezerwacje (tylko dev/test).')]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly KernelInterface $kernel,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->kernel->getEnvironment() === 'prod') {
            $output->writeln('<error>Nie można uruchomić generatora danych demo w środowisku produkcyjnym.</error>');

            return Command::FAILURE;
        }

        $subjects = [];
        foreach ([
            'matematyka' => 'Matematyka',
            'fizyka' => 'Fizyka',
            'chemia' => 'Chemia',
            'informatyka' => 'Informatyka',
            'jezyk-angielski' => 'Język angielski',
            'biologia' => 'Biologia',
            'geografia' => 'Geografia',
            'jezyk-polski' => 'Język polski',
            'historia' => 'Historia',
            'jezyk-francuski' => 'Język francuski',
        ] as $slug => $name) {
            $subject = $this->entityManager->getRepository(Subject::class)->findOneBy(['slug' => $slug]);
            if (!$subject instanceof Subject) {
                $subject = (new Subject())->setName($name)->setSlug($slug);
                $this->entityManager->persist($subject);
            }
            $subjects[$slug] = $subject;
        }

        $levels = [];
        foreach ([
            'Szkoła podstawowa',
            'Szkoła średnia – poziom podstawowy',
            'Szkoła średnia – poziom rozszerzony',
            'Studia',
        ] as $index => $name) {
            $level = $this->entityManager->getRepository(EducationLevel::class)->findOneBy(['name' => $name]);
            if (!$level instanceof EducationLevel) {
                $level = (new EducationLevel())->setName($name)->setSortOrder($index + 1);
                $this->entityManager->persist($level);
            }
            $levels[$name] = $level;
        }

        $this->entityManager->flush();

        $this->createUser('admin@demo.pl', 'Anna', 'Administrator', ['ROLE_ADMIN'], 'Demo1234!');
        $this->createUser('admin@tutor.com', 'Anna', 'Administrator', ['ROLE_ADMIN'], 'Demo1234!');

        $students = [];
        foreach ([
            ['uczen@demo.pl', 'Jan', 'Uczeń'],
            ['rodzic@demo.pl', 'Ewa', 'Nowicka'],
            ['ola.kaczmarek@demo.pl', 'Ola', 'Kaczmarek'],
            ['bartek.wisniewski@demo.pl', 'Bartosz', 'Wiśniewski'],
            ['zuzanna.wojcik@demo.pl', 'Zuzanna', 'Wójcik'],
            ['filip.kowalski@demo.pl', 'Filip', 'Kowalski'],
            ['amelia.kaminska@demo.pl', 'Amelia', 'Kamińska'],
            ['jakub.lewandowski@demo.pl', 'Jakub', 'Lewandowski'],
            ['natalia.dabrowska@demo.pl', 'Natalia', 'Dąbrowska'],
            ['szymon.zielinski@demo.pl', 'Szymon', 'Zieliński'],
            ['maja.szymanska@demo.pl', 'Maja', 'Szymańska'],
            ['kacper.wozniak@demo.pl', 'Kacper', 'Woźniak'],
            ['wiktoria.mazur@demo.pl', 'Wiktoria', 'Mazur'],
            ['mateusz.jankowski@demo.pl', 'Mateusz', 'Jankowski'],
            ['aleksandra.krawczyk@demo.pl', 'Aleksandra', 'Krawczyk'],
        ] as [$email, $firstName, $lastName]) {
            $students[] = $this->createUser($email, $firstName, $lastName, ['ROLE_USER'], 'Demo1234!');
        }

        $tutorData = [
            [
                'email' => 'maja.nowak@demo.pl',
                'firstName' => 'Maja',
                'lastName' => 'Nowak',
                'city' => 'Warszawa',
                'subjects' => ['matematyka', 'fizyka'],
                'levelIndexes' => [1, 2],
                'price' => 90,
                'description' => 'Pomagam zrozumieć matematykę i fizykę bez stresu. Uczę na prostych przykładach i przygotowuję do egzaminów.',
                'education' => 'Magisterka matematyki, 6 lat doświadczenia.',
                'onsite' => true,
            ],
            [
                'email' => 'piotr.zielinski@demo.pl',
                'firstName' => 'Piotr',
                'lastName' => 'Zieliński',
                'city' => 'Kraków',
                'subjects' => ['jezyk-angielski', 'jezyk-francuski'],
                'levelIndexes' => [2, 3],
                'price' => 110,
                'description' => 'Prowadzę praktyczne konwersacje i pomagam przełamać barierę językową.',
                'education' => 'Filologia angielska, certyfikat CELTA.',
                'onsite' => false,
            ],
            [
                'email' => 'kasia.lewandowska@demo.pl',
                'firstName' => 'Katarzyna',
                'lastName' => 'Lewandowska',
                'city' => 'Wrocław',
                'subjects' => ['informatyka', 'matematyka'],
                'levelIndexes' => [0, 1],
                'price' => 120,
                'description' => 'Uczę programowania od podstaw: Python, algorytmy i przygotowanie do projektów.',
                'education' => 'Inżynierka informatyki, 5 lat doświadczenia.',
                'onsite' => true,
            ],
            [
                'email' => 'adam.kowalski@demo.pl',
                'firstName' => 'Adam',
                'lastName' => 'Kowalski',
                'city' => 'Gdańsk',
                'subjects' => ['chemia', 'matematyka'],
                'price' => 65,
                'description' => 'Wyjaśniam chemię i matematykę krok po kroku, z naciskiem na samodzielne rozwiązywanie zadań.',
                'education' => 'Absolwent chemii, 4 lata pracy z uczniami.',
                'onsite' => true,
            ],
            [
                'email' => 'zofia.wisniewska@demo.pl',
                'firstName' => 'Zofia',
                'lastName' => 'Wiśniewska',
                'city' => 'Poznań',
                'subjects' => ['biologia', 'chemia'],
                'price' => 70,
                'description' => 'Przygotowuję do sprawdzianów i matury, porządkując nawet trudne zagadnienia.',
                'education' => 'Studentka medycyny, laureatka olimpiady biologicznej.',
                'onsite' => false,
            ],
            [
                'email' => 'michal.wojcik@demo.pl',
                'firstName' => 'Michał',
                'lastName' => 'Wójcik',
                'city' => 'Łódź',
                'subjects' => ['fizyka', 'informatyka'],
                'price' => 75,
                'description' => 'Łączę teorię z praktyką i pokazuję, jak fizyka pomaga zrozumieć technologię.',
                'education' => 'Magister fizyki technicznej.',
                'onsite' => true,
            ],
            [
                'email' => 'julia.kaminska@demo.pl',
                'firstName' => 'Julia',
                'lastName' => 'Kamińska',
                'city' => 'Lublin',
                'subjects' => ['jezyk-angielski', 'jezyk-polski'],
                'price' => 85,
                'description' => 'Pomagam swobodnie mówić po angielsku i pisać klarowne wypowiedzi po polsku.',
                'education' => 'Filologia polska i angielska.',
                'onsite' => false,
            ],
            [
                'email' => 'tomasz.szymanski@demo.pl',
                'firstName' => 'Tomasz',
                'lastName' => 'Szymański',
                'city' => 'Warszawa',
                'subjects' => ['matematyka', 'fizyka'],
                'price' => 95,
                'description' => 'Przygotowuję do matury rozszerzonej, skupiając się na metodach i dobrym planie nauki.',
                'education' => 'Nauczyciel matematyki, 8 lat doświadczenia.',
                'onsite' => true,
            ],
            [
                'email' => 'alicja.dabrowska@demo.pl',
                'firstName' => 'Alicja',
                'lastName' => 'Dąbrowska',
                'city' => 'Gdynia',
                'subjects' => ['jezyk-polski', 'historia'],
                'price' => 60,
                'description' => 'Pomagam interpretować teksty i układać wydarzenia historyczne w zrozumiałą całość.',
                'education' => 'Absolwentka historii i studiów podyplomowych z nauczania.',
                'onsite' => true,
            ],
            [
                'email' => 'pawel.wozniak@demo.pl',
                'firstName' => 'Paweł',
                'lastName' => 'Woźniak',
                'city' => 'Katowice',
                'subjects' => ['geografia', 'matematyka'],
                'price' => 80,
                'description' => 'Pokazuję, jak łączyć mapy, dane i obliczenia podczas nauki geografii.',
                'education' => 'Magister geografii, doświadczenie w pracy z młodzieżą.',
                'onsite' => false,
            ],
            [
                'email' => 'natalia.mazur@demo.pl',
                'firstName' => 'Natalia',
                'lastName' => 'Mazur',
                'city' => 'Białystok',
                'subjects' => ['jezyk-angielski', 'biologia'],
                'price' => 105,
                'description' => 'Prowadzę spokojne, uporządkowane lekcje z angielskiego i biologii.',
                'education' => 'Absolwentka biologii molekularnej, certyfikat językowy C1.',
                'onsite' => true,
            ],
            [
                'email' => 'krzysztof.krawczyk@demo.pl',
                'firstName' => 'Krzysztof',
                'lastName' => 'Krawczyk',
                'city' => 'Rzeszów',
                'subjects' => ['chemia', 'fizyka'],
                'price' => 100,
                'description' => 'Przygotowuję do egzaminów i pokazuję praktyczne zastosowania nauk ścisłych.',
                'education' => 'Doktorant chemii, 7 lat doświadczenia w korepetycjach.',
                'onsite' => false,
            ],
            [
                'email' => 'marta.kaczmarek@demo.pl',
                'firstName' => 'Marta',
                'lastName' => 'Kaczmarek',
                'city' => 'Toruń',
                'subjects' => ['jezyk-francuski', 'jezyk-angielski'],
                'price' => 55,
                'description' => 'Uczę języków przez rozmowę, krótkie ćwiczenia i tematy bliskie uczniom.',
                'education' => 'Filologia romańska, doświadczenie w pracy z dziećmi i dorosłymi.',
                'onsite' => true,
            ],
            [
                'email' => 'jakub.krol@demo.pl',
                'firstName' => 'Jakub',
                'lastName' => 'Król',
                'city' => 'Szczecin',
                'subjects' => ['informatyka', 'matematyka'],
                'price' => 115,
                'description' => 'Pomagam z programowaniem, algorytmami i przygotowaniem do konkursów.',
                'education' => 'Inżynier informatyki, programista i mentor.',
                'onsite' => false,
            ],
            [
                'email' => 'weronika.pawlak@demo.pl',
                'firstName' => 'Weronika',
                'lastName' => 'Pawlak',
                'city' => 'Opole',
                'subjects' => ['biologia', 'jezyk-polski'],
                'price' => 90,
                'description' => 'Pomagam przygotować się do matury i rozwijać skuteczne nawyki uczenia się.',
                'education' => 'Absolwentka biologii i filologii polskiej.',
                'onsite' => true,
            ],
        ];

        $levels = array_values($levels);
        $tutorOffers = [];
        foreach ($tutorData as $tutorIndex => $data) {
            $offers = [];
            foreach ($data['subjects'] as $offerIndex => $subjectSlug) {
                $subjectName = $subjects[$subjectSlug]->getName();
                $price = $data['price'];
                if ($offerIndex === 1) {
                    $price += $tutorIndex % 2 === 0 ? -10 : 10;
                    $price = max(50, min(120, $price));
                }

                $offers[] = [
                    'subject' => $subjectSlug,
                    'level' => $data['levelIndexes'][$offerIndex] ?? (($tutorIndex + $offerIndex) % count($levels)),
                    'title' => $subjectName.' — '.($offerIndex === 0 ? 'lekcje indywidualne' : 'przygotowanie do egzaminu'),
                    'price' => $price,
                    'mode' => $offerIndex === 1 && $data['onsite'] ? 'onsite' : 'online',
                ];
            }

            $tutorOffers[] = $this->createTutor([
                'email' => $data['email'],
                'firstName' => $data['firstName'],
                'lastName' => $data['lastName'],
                'displayName' => $data['firstName'].' '.$data['lastName'],
                'city' => $data['city'],
                'description' => $data['description'],
                'education' => $data['education'],
                'online' => true,
                'onsite' => $data['onsite'],
                'offers' => $offers,
            ], $subjects, $levels);
        }

        $this->entityManager->flush();
        $this->createDemoReservations($tutorOffers, $students);
        $this->entityManager->flush();

        $output->writeln('<info>Przykładowe dane TutorBook są gotowe.</info>');
        $output->writeln(sprintf('Utworzono lub uzupełniono %d korepetytorów, %d uczniów, ich oferty i przykładowe rezerwacje.', count($tutorOffers), count($students)));
        $output->writeln('Konto administratora: <info>admin@tutor.com</info> (hasło demo: <info>Demo1234!</info>)');

        return Command::SUCCESS;
    }

    /**
     * @param array<string> $roles
     */
    private function createUser(string $email, string $firstName, string $lastName, array $roles, string $password): User
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => mb_strtolower($email)]);
        if (!$user instanceof User) {
            $user = (new User())
                ->setEmail($email)
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setRoles($roles);
            $user->setPassword($this->passwordHasher->hashPassword($user, $password));
            $this->entityManager->persist($user);
        } else {
            $missingRoles = array_diff($roles, $user->getRoles());
            if ($missingRoles !== []) {
                $user->setRoles([...$user->getRoles(), ...$missingRoles]);
            }
        }

        return $user;
    }

    /**
     * @param array{
     *     email: string,
     *     firstName: string,
     *     lastName: string,
     *     displayName: string,
     *     city: string,
     *     description: string,
     *     education: string,
     *     online: bool,
     *     onsite: bool,
     *     offers: list<array{subject: string, level: int, title: string, price: int, mode: string}>
     * } $data
     * @param array<string, Subject> $subjects
     * @param list<EducationLevel> $levels
     * @return list<TutorOffer>
     */
    private function createTutor(array $data, array $subjects, array $levels): array
    {
        $user = $this->createUser(
            $data['email'],
            $data['firstName'],
            $data['lastName'],
            ['ROLE_TUTOR'],
            'Demo1234!',
        );

        $profile = $user->getTutorProfile();
        if (!$profile instanceof TutorProfile) {
            $profile = new TutorProfile($user);
            $this->entityManager->persist($profile);
        }

        $profile
            ->setDisplayName($data['displayName'])
            ->setDescription($data['description'])
            ->setEducation($data['education'])
            ->setCity($data['city'])
            ->setOnlineAvailable($data['online'])
            ->setOnsiteAvailable($data['onsite'])
            ->setVerificationStatus(TutorProfile::VERIFICATION_APPROVED)
            ->setPublic(true);

        $offers = [];
        foreach ($data['offers'] as $offerData) {
            $subject = $subjects[$offerData['subject']];
            $level = $levels[$offerData['level']];
            $offer = null;
            foreach ($profile->getOffers() as $existingOffer) {
                if ($existingOffer->getSubject()->getId() === $subject->getId()
                    && $existingOffer->getEducationLevel()->getId() === $level->getId()) {
                    $offer = $existingOffer;
                    break;
                }
            }

            if (!$offer instanceof TutorOffer) {
                $offer = (new TutorOffer($profile, $subject, $level))
                    ->setTitle($offerData['title'])
                    ->setDescription($data['description'])
                    ->setPrice($offerData['price'])
                    ->setDurationMinutes(60)
                    ->setLessonMode($offerData['mode'])
                    ->setActive(true);
                $this->entityManager->persist($offer);
            }
            $offers[] = $offer;
        }

        if ($profile->getAvailabilities()->isEmpty()) {
            $profile->addAvailability(new Availability(
                $profile,
                1,
                new \DateTimeImmutable('16:00:00'),
                new \DateTimeImmutable('20:00:00'),
            ));
            $profile->addAvailability(new Availability(
                $profile,
                3,
                new \DateTimeImmutable('15:00:00'),
                new \DateTimeImmutable('19:00:00'),
            ));
            $profile->addAvailability(new Availability(
                $profile,
                6,
                new \DateTimeImmutable('09:00:00'),
                new \DateTimeImmutable('14:00:00'),
            ));
        }

        return $offers;
    }

    /**
     * @param list<list<TutorOffer>> $tutorOffers
     * @param list<User> $students
     */
    private function createDemoReservations(array $tutorOffers, array $students): void
    {
        foreach ($tutorOffers as $tutorIndex => $offers) {
            $pastStart = (new \DateTimeImmutable('monday this week'))
                ->modify(sprintf('-%d weeks', 1 + ($tutorIndex % 4)))
                ->setTime(16, 0);
            $futureStart = (new \DateTimeImmutable('next saturday'))
                ->modify(sprintf('+%d weeks', $tutorIndex % 4))
                ->setTime(10, 0);

            foreach ([
                [$offers[0], $students[$tutorIndex], $pastStart, Reservation::COMPLETED],
                [$offers[1], $students[($tutorIndex + 1) % count($students)], $futureStart, $tutorIndex % 2 === 0 ? Reservation::CONFIRMED : Reservation::PENDING],
            ] as [$offer, $student, $startAt, $status]) {
                $existing = $this->entityManager->getRepository(Reservation::class)->findOneBy([
                    'offer' => $offer,
                    'student' => $student,
                ]);
                if ($existing instanceof Reservation) {
                    continue;
                }

                $reservation = (new Reservation($offer, $student, $startAt))
                    ->setStatus($status)
                    ->setStudentNote('Przykładowa rezerwacja demonstracyjna.');
                $this->entityManager->persist($reservation);
            }
        }
    }
}
