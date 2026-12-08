<?php

namespace App\Command;

use App\Entity\Availability;
use App\Entity\EducationLevel;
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

#[AsCommand(name: 'app:demo:seed', description: 'Dodaje przykładowe konta, profile korepetytorów i oferty.')]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $subjects = [];
        foreach ([
            'matematyka' => 'Matematyka',
            'fizyka' => 'Fizyka',
            'chemia' => 'Chemia',
            'informatyka' => 'Informatyka',
            'jezyk-angielski' => 'Język angielski',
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
        $this->createUser('uczen@demo.pl', 'Jan', 'Uczeń', ['ROLE_USER'], 'Demo1234!');
        $this->createUser('rodzic@demo.pl', 'Ewa', 'Nowicka', ['ROLE_USER'], 'Demo1234!');

        $this->createTutor([
            'email' => 'maja.nowak@demo.pl',
            'firstName' => 'Maja',
            'lastName' => 'Nowak',
            'displayName' => 'Maja Nowak',
            'city' => 'Warszawa',
            'description' => 'Pomagam zrozumieć matematykę i fizykę bez stresu. Uczę z wykorzystaniem prostych przykładów i przygotowuję do egzaminów.',
            'education' => 'Magisterka matematyki, 6 lat doświadczenia.',
            'online' => true,
            'onsite' => true,
            'subject' => $subjects['matematyka'],
            'level' => $levels['Szkoła średnia – poziom podstawowy'],
            'title' => 'Matematyka dla szkół średnich',
            'price' => '90.00',
            'mode' => 'online',
        ]);

        $this->createTutor([
            'email' => 'piotr.zielinski@demo.pl',
            'firstName' => 'Piotr',
            'lastName' => 'Zieliński',
            'displayName' => 'Piotr Zieliński',
            'city' => 'Kraków',
            'description' => 'Angielski praktyczny dla uczniów i studentów. Konwersacje, gramatyka i przygotowanie do matury.',
            'education' => 'Filologia angielska, certyfikat CELTA.',
            'online' => true,
            'onsite' => false,
            'subject' => $subjects['jezyk-angielski'],
            'level' => $levels['Szkoła średnia – poziom rozszerzony'],
            'title' => 'Angielski do matury',
            'price' => '110.00',
            'mode' => 'online',
        ]);

        $this->createTutor([
            'email' => 'kasia.lewandowska@demo.pl',
            'firstName' => 'Katarzyna',
            'lastName' => 'Lewandowska',
            'displayName' => 'Katarzyna Lewandowska',
            'city' => 'Wrocław',
            'description' => 'Nauczę programowania od podstaw: Python, algorytmy i przygotowanie do projektów szkolnych.',
            'education' => 'Inżynierka informatyki, 5 lat doświadczenia programistycznego.',
            'online' => true,
            'onsite' => true,
            'subject' => $subjects['informatyka'],
            'level' => $levels['Szkoła podstawowa'],
            'title' => 'Programowanie w Pythonie',
            'price' => '120.00',
            'mode' => 'hybrid',
        ]);

        $this->entityManager->flush();

        $output->writeln('<info>Dodano przykładowe dane TutorBook.</info>');
        $output->writeln('Konta demo (hasło: <info>Demo1234!</info>):');
        $output->writeln('  admin@demo.pl');
        $output->writeln('  uczen@demo.pl');
        $output->writeln('  rodzic@demo.pl');
        $output->writeln('  maja.nowak@demo.pl');
        $output->writeln('  piotr.zielinski@demo.pl');
        $output->writeln('  kasia.lewandowska@demo.pl');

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
     *     subject: Subject,
     *     level: EducationLevel,
     *     title: string,
     *     price: string,
     *     mode: string
     * } $data
     */
    private function createTutor(array $data): void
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

        $offerExists = false;
        foreach ($profile->getOffers() as $offer) {
            if ($offer->getSubject()->getId() === $data['subject']->getId()
                && $offer->getEducationLevel()->getId() === $data['level']->getId()) {
                $offerExists = true;
                break;
            }
        }

        if (!$offerExists) {
            $offer = (new TutorOffer($profile, $data['subject'], $data['level']))
                ->setTitle($data['title'])
                ->setDescription($data['description'])
                ->setPrice($data['price'])
                ->setDurationMinutes(60)
                ->setLessonMode($data['mode'] === 'hybrid' ? 'online' : $data['mode'])
                ->setActive(true);
            $this->entityManager->persist($offer);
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
    }
}
