<?php

namespace App\Controller;

use App\Entity\EducationLevel;
use App\Entity\Subject;
use App\Entity\TutorOffer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $subjects = $entityManager->getRepository(Subject::class)->findBy(['active' => true], ['name' => 'ASC']);
        $levels = $entityManager->getRepository(EducationLevel::class)->findBy(['active' => true], ['sortOrder' => 'ASC']);
        $selectedSubject = $request->query->getString('subject');
        $selectedLevel = $request->query->getString('level');
        $selectedMode = $request->query->getString('mode');
        $maxPrice = $request->query->getString('maxPrice');

        $query = $entityManager->createQueryBuilder()
            ->select('offer', 'tutor', 'owner', 'subject', 'level')
            ->from(TutorOffer::class, 'offer')
            ->join('offer.tutor', 'tutor')
            ->join('tutor.user', 'owner')
            ->join('offer.subject', 'subject')
            ->join('offer.educationLevel', 'level')
            ->where('offer.active = true')
            ->andWhere('tutor.public = true')
            ->andWhere('tutor.verificationStatus = :approved')
            ->andWhere('owner.active = true')
            ->andWhere('((offer.lessonMode = :online AND tutor.onlineAvailable = true) OR (offer.lessonMode = :onsite AND tutor.onsiteAvailable = true))')
            ->setParameter('online', 'online')
            ->setParameter('onsite', 'onsite')
            ->setParameter('approved', \App\Entity\TutorProfile::VERIFICATION_APPROVED)
            ->orderBy('offer.price', 'ASC');

        if ($selectedSubject !== '') {
            $query->andWhere('subject.slug = :subject')->setParameter('subject', $selectedSubject);
        }
        if ($selectedLevel !== '') {
            $query->andWhere('level.id = :level')->setParameter('level', ctype_digit($selectedLevel) ? (int) $selectedLevel : 0);
        }
        if (in_array($selectedMode, ['online', 'onsite'], true)) {
            $query->andWhere('offer.lessonMode = :mode')->setParameter('mode', $selectedMode);
        } else {
            $selectedMode = '';
        }
        if ($maxPrice !== '' && is_numeric($maxPrice) && (float) $maxPrice > 0) {
            $query->andWhere('offer.price <= :maxPrice')->setParameter('maxPrice', number_format((float) $maxPrice, 2, '.', ''));
        } else {
            $maxPrice = '';
        }

        $tutors = $query->getQuery()->getResult();

        return $this->render('home/index.html.twig', [
            'subjects' => $subjects,
            'levels' => $levels,
            'tutors' => $tutors,
            'selectedSubject' => $selectedSubject,
            'selectedLevel' => $selectedLevel,
            'selectedMode' => $selectedMode,
            'maxPrice' => $maxPrice,
        ]);
    }
}
