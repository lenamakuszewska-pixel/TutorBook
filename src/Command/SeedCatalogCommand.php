<?php

namespace App\Command;

use App\Entity\EducationLevel;
use App\Entity\Subject;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:seed', description: 'Dodaje podstawowe przedmioty i poziomy nauczania.')]
final class SeedCatalogCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $subjects = [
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
        ];
        foreach ($subjects as $slug => $name) {
            if (!$this->entityManager->getRepository(Subject::class)->findOneBy(['slug' => $slug])) {
                $this->entityManager->persist((new Subject())->setName($name)->setSlug($slug));
            }
        }

        $levels = [
            'Szkoła podstawowa',
            'Szkoła średnia – poziom podstawowy',
            'Szkoła średnia – poziom rozszerzony',
            'Studia',
        ];
        foreach ($levels as $index => $name) {
            if (!$this->entityManager->getRepository(EducationLevel::class)->findOneBy(['name' => $name])) {
                $this->entityManager->persist((new EducationLevel())->setName($name)->setSortOrder($index + 1));
            }
        }

        $this->entityManager->flush();
        $output->writeln('<info>Katalog przedmiotów i poziomów jest gotowy.</info>');

        return Command::SUCCESS;
    }
}
