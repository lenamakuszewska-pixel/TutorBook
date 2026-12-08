<?php

namespace App\Controller;

use App\Entity\Availability;
use App\Entity\AvailabilityException;
use App\Entity\EducationLevel;
use App\Entity\Reservation;
use App\Entity\Review;
use App\Entity\Subject;
use App\Entity\TutorOffer;
use App\Entity\TutorProfile;
use App\Entity\User;
use App\Service\AvailabilityService;
use App\Security\Voter\TutorProfileVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TutorController extends AbstractController
{
    #[Route('/tutor/{id<\d+>}', name: 'app_tutor_show', methods: ['GET'])]
    public function show(int $id, Request $request, EntityManagerInterface $entityManager, AvailabilityService $availability): Response
    {
        $profile = $entityManager->getRepository(TutorProfile::class)->find($id);
        if (!$profile || !$profile->isPublic()
            || $profile->getVerificationStatus() !== TutorProfile::VERIFICATION_APPROVED
            || !$profile->getUser()->isActive()) {
            throw $this->createNotFoundException();
        }

        $dateInput = $request->query->getString('date');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput) ?: new \DateTimeImmutable('tomorrow');
        $offerId = $request->query->getInt('offer');
        $selectedOffer = null;
        foreach ($profile->getOffers() as $offer) {
            if ($offer->isActive() && ($offerId === 0 || $offer->getId() === $offerId)) {
                $selectedOffer = $offer;
                break;
            }
        }
        $reviews = $entityManager->createQueryBuilder()
            ->select('review', 'author', 'reservation')
            ->from(Review::class, 'review')
            ->join('review.reservation', 'reservation')
            ->join('review.author', 'author')
            ->where('reservation.tutor = :tutor')
            ->setParameter('tutor', $profile)
            ->orderBy('review.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('tutor/show.html.twig', [
            'tutor' => $profile,
            'offers' => $profile->getOffers()->filter(static fn (TutorOffer $offer) => $offer->isActive()),
            'selectedOffer' => $selectedOffer,
            'date' => $date,
            'slots' => $selectedOffer ? $availability->availableSlots($profile, $date, $selectedOffer->getDurationMinutes()) : [],
            'reviews' => $reviews,
        ]);
    }

    #[Route('/tutor/dashboard', name: 'app_tutor_dashboard', methods: ['GET'])]
    public function dashboard(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->getTutorProfile()) {
            return $this->redirectToRoute('app_tutor_profile');
        }
        $reservations = $entityManager->getRepository(Reservation::class)->findBy(
            ['tutor' => $user->getTutorProfile()],
            ['startAt' => 'ASC'],
        );
        $income = array_reduce(
            $reservations,
            static fn (float $sum, Reservation $r) => $sum + ($r->getStatus() === Reservation::COMPLETED ? (float) $r->getPrice() : 0),
            0.0,
        );

        return $this->render('tutor/dashboard.html.twig', [
            'tutor' => $user->getTutorProfile(),
            'reservations' => $reservations,
            'income' => $income,
        ]);
    }

    #[Route('/tutor/profile', name: 'app_tutor_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $profile = $user->getTutorProfile() ?? new TutorProfile($user);
        $this->denyAccessUnlessGranted(TutorProfileVoter::EDIT, $profile);

        if ($request->isMethod('POST')) {
            $this->validateCsrf($request, 'tutor-profile');
            $displayName = trim($request->request->getString('displayName'));
            $description = trim($request->request->getString('description'));
            $onlineAvailable = $request->request->has('onlineAvailable');
            $onsiteAvailable = $request->request->has('onsiteAvailable');
            if ($displayName === '' || $description === '' || (!$onlineAvailable && !$onsiteAvailable)) {
                $this->addFlash('error', 'Nazwa, opis i co najmniej jedna forma prowadzenia zajęć są wymagane.');
            } else {
                $profile->setDisplayName($displayName)
                    ->setDescription($description)
                    ->setEducation($request->request->getString('education') ?: null)
                    ->setCity($request->request->getString('city') ?: null)
                    ->setOnlineAvailable($onlineAvailable)
                    ->setOnsiteAvailable($onsiteAvailable)
                    ->setVerificationStatus(TutorProfile::VERIFICATION_APPROVED)
                    ->setPublic(true);
                $user->setRoles(['ROLE_USER', 'ROLE_TUTOR']);
                $entityManager->persist($profile);
                $entityManager->flush();
                $this->addFlash('success', 'Profil zapisany i zatwierdzony. Dodaj aktywną ofertę, aby uczniowie mogli go znaleźć.');

                return $this->redirectToRoute('app_tutor_dashboard');
            }
        }

        return $this->render('tutor/profile.html.twig', ['tutor' => $profile]);
    }

    #[Route('/tutor/offers/new', name: 'app_tutor_offer_new', methods: ['GET', 'POST'])]
    public function newOffer(Request $request, EntityManagerInterface $entityManager): Response
    {
        $profile = $this->currentTutor();
        if ($request->isMethod('POST')) {
            $this->validateCsrf($request, 'tutor-offer');
            $subject = $entityManager->getRepository(Subject::class)->find($request->request->getInt('subject'));
            $level = $entityManager->getRepository(EducationLevel::class)->find($request->request->getInt('level'));
            $price = $request->request->getString('price');
            $duration = $request->request->getInt('duration');
            $mode = $request->request->getString('mode');
            $title = trim($request->request->getString('title'));
            if (!$subject || !$level || !is_numeric($price) || (float) $price <= 0
                || $duration < 15 || $duration > 240 || !in_array($mode, ['online', 'onsite'], true)
                || $title === ''
                || ($mode === 'online' && !$profile->isOnlineAvailable())
                || ($mode === 'onsite' && !$profile->isOnsiteAvailable())) {
                $this->addFlash('error', 'Uzupełnij poprawnie wszystkie wymagane pola oferty.');
            } else {
                $offer = (new TutorOffer($profile, $subject, $level))
                    ->setTitle($title)
                    ->setDescription($request->request->getString('description') ?: null)
                    ->setPrice($price)
                    ->setDurationMinutes($duration)
                    ->setLessonMode($mode);
                $entityManager->persist($offer);
                $entityManager->flush();
                $this->addFlash('success', 'Oferta została dodana.');

                return $this->redirectToRoute('app_tutor_dashboard');
            }
        }

        return $this->render('tutor/offer_form.html.twig', [
            'subjects' => $entityManager->getRepository(Subject::class)->findBy(['active' => true], ['name' => 'ASC']),
            'levels' => $entityManager->getRepository(EducationLevel::class)->findBy(['active' => true], ['sortOrder' => 'ASC']),
            'tutor' => $profile,
        ]);
    }

    #[Route('/tutor/offers/{id<\d+>}/edit', name: 'app_tutor_offer_edit', methods: ['GET', 'POST'])]
    public function editOffer(TutorOffer $offer, Request $request, EntityManagerInterface $entityManager): Response
    {
        $profile = $this->currentTutor();
        $this->denyAccessUnlessGranted(TutorProfileVoter::EDIT, $offer->getTutor());
        if ($request->isMethod('POST')) {
            $this->validateCsrf($request, 'tutor-offer-'.$offer->getId());
            $subject = $entityManager->getRepository(Subject::class)->find($request->request->getInt('subject'));
            $level = $entityManager->getRepository(EducationLevel::class)->find($request->request->getInt('level'));
            $price = $request->request->getString('price');
            $duration = $request->request->getInt('duration');
            $mode = $request->request->getString('mode');
            $title = trim($request->request->getString('title'));
            if (!$subject || !$level || !is_numeric($price) || (float) $price <= 0
                || $duration < 15 || $duration > 240 || !in_array($mode, ['online', 'onsite'], true)
                || $title === ''
                || ($mode === 'online' && !$profile->isOnlineAvailable())
                || ($mode === 'onsite' && !$profile->isOnsiteAvailable())) {
                $this->addFlash('error', 'Uzupełnij poprawnie wszystkie wymagane pola oferty.');
            } else {
                $offer->setSubject($subject)
                    ->setEducationLevel($level)
                    ->setTitle($title)
                    ->setDescription($request->request->getString('description') ?: null)
                    ->setPrice($price)
                    ->setDurationMinutes($duration)
                    ->setLessonMode($mode);
                $entityManager->flush();
                $this->addFlash('success', 'Oferta została zaktualizowana.');
                return $this->redirectToRoute('app_tutor_dashboard');
            }
        }

        return $this->render('tutor/offer_form.html.twig', [
            'offer' => $offer,
            'subjects' => $entityManager->getRepository(Subject::class)->findBy(['active' => true], ['name' => 'ASC']),
            'levels' => $entityManager->getRepository(EducationLevel::class)->findBy(['active' => true], ['sortOrder' => 'ASC']),
            'tutor' => $profile,
        ]);
    }

    #[Route('/tutor/offers/{id<\d+>}/toggle', name: 'app_tutor_offer_toggle', methods: ['POST'])]
    public function toggleOffer(TutorOffer $offer, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'tutor-offer-toggle-'.$offer->getId());
        $this->currentTutor();
        $this->denyAccessUnlessGranted(TutorProfileVoter::EDIT, $offer->getTutor());
        $offer->setActive(!$offer->isActive());
        $entityManager->flush();
        $this->addFlash('success', 'Widoczność oferty została zmieniona.');
        return $this->redirectToRoute('app_tutor_dashboard');
    }

    #[Route('/tutor/availability', name: 'app_tutor_availability', methods: ['GET', 'POST'])]
    public function availability(Request $request, EntityManagerInterface $entityManager): Response
    {
        $profile = $this->currentTutor();
        if ($request->isMethod('POST')) {
            $action = $request->request->getString('action');
            $this->validateCsrf($request, 'tutor-availability');
            if ($action === 'weekly') {
                $day = $request->request->getInt('day');
                $start = \DateTimeImmutable::createFromFormat('!H:i', $request->request->getString('start'));
                $end = \DateTimeImmutable::createFromFormat('!H:i', $request->request->getString('end'));
                if ($day < 1 || $day > 7 || !$start || !$end || $end <= $start) {
                    $this->addFlash('error', 'Sprawdź dzień oraz godziny harmonogramu.');
                } else {
                    $entityManager->persist(new Availability($profile, $day, $start, $end));
                    $entityManager->flush();
                    $this->addFlash('success', 'Godziny pracy zostały dodane.');
                }
            } elseif ($action === 'exception') {
                $start = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $request->request->getString('startAt'));
                $end = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $request->request->getString('endAt'));
                $type = $request->request->getString('type');
                if (!$start || !$end || $start <= new \DateTimeImmutable() || $end <= $start
                    || !in_array($type, [AvailabilityException::BLOCK, AvailabilityException::EXTRA], true)) {
                    $this->addFlash('error', 'Sprawdź datę, zakres i typ wyjątku.');
                } else {
                    $exception = new AvailabilityException($profile, $start, $end, $type);
                    $exception->setReason($request->request->getString('reason') ?: null);
                    $entityManager->persist($exception);
                    $entityManager->flush();
                    $this->addFlash('success', 'Wyjątek w kalendarzu został zapisany.');
                }
            }
        }

        return $this->render('tutor/availability.html.twig', ['tutor' => $profile]);
    }

    #[Route('/tutor/availability/{id<\d+>}/remove', name: 'app_tutor_availability_remove', methods: ['POST'])]
    public function removeAvailability(Availability $item, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'availability-remove-'.$item->getId());
        $this->currentTutor();
        $this->denyAccessUnlessGranted(TutorProfileVoter::EDIT, $item->getTutor());
        $entityManager->remove($item);
        $entityManager->flush();
        $this->addFlash('success', 'Godziny dostępności zostały usunięte.');
        return $this->redirectToRoute('app_tutor_availability');
    }

    #[Route('/tutor/exceptions/{id<\d+>}/remove', name: 'app_tutor_exception_remove', methods: ['POST'])]
    public function removeException(AvailabilityException $item, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'exception-remove-'.$item->getId());
        $this->currentTutor();
        $this->denyAccessUnlessGranted(TutorProfileVoter::EDIT, $item->getTutor());
        $entityManager->remove($item);
        $entityManager->flush();
        $this->addFlash('success', 'Wyjątek został usunięty.');
        return $this->redirectToRoute('app_tutor_availability');
    }

    private function currentTutor(): TutorProfile
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->getTutorProfile()) {
            throw $this->createNotFoundException('Najpierw uzupełnij profil korepetytora.');
        }

        return $user->getTutorProfile();
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }
    }
}
