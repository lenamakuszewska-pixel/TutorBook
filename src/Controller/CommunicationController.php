<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\Notification;
use App\Entity\Reservation;
use App\Entity\TutorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CommunicationController extends AbstractController
{
    #[Route('/notifications', name: 'app_notifications', methods: ['GET'])]
    public function notifications(EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $items = $entityManager->getRepository(Notification::class)->findBy(['user' => $user], ['createdAt' => 'DESC']);

        return $this->render('communication/notifications.html.twig', ['notifications' => $items]);
    }

    #[Route('/notifications/{id<\d+>}/read', name: 'app_notification_read', methods: ['POST'])]
    public function markRead(Notification $notification, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'notification-'.$notification->getId());
        if ($notification->getUser()->getId() !== $this->requireUser()->getId()) {
            throw $this->createAccessDeniedException();
        }
        $notification->markRead();
        $entityManager->flush();

        return $this->redirectToRoute('app_notifications');
    }

    #[Route('/messages', name: 'app_messages', methods: ['GET'])]
    public function conversations(EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $conversations = $entityManager->createQueryBuilder()
            ->select('conversation', 'tutor', 'owner', 'student')
            ->from(Conversation::class, 'conversation')
            ->join('conversation.tutor', 'tutor')
            ->join('tutor.user', 'owner')
            ->join('conversation.student', 'student')
            ->where('conversation.student = :user OR owner = :user')
            ->setParameter('user', $user)
            ->orderBy('conversation.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('communication/conversations.html.twig', ['conversations' => $conversations]);
    }

    #[Route('/messages/tutor/{id<\d+>}', name: 'app_message_start', methods: ['POST'])]
    public function start(TutorProfile $tutor, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'message-start-'.$tutor->getId());
        $student = $this->requireUser();
        if ($tutor->getUser()->getId() === $student->getId() || !$tutor->isPublic()
            || $tutor->getVerificationStatus() !== TutorProfile::VERIFICATION_APPROVED
            || !$tutor->getUser()->isActive()) {
            throw $this->createAccessDeniedException();
        }
        $conversation = $entityManager->getRepository(Conversation::class)->findOneBy(['student' => $student, 'tutor' => $tutor]);
        if (!$conversation) {
            $conversation = new Conversation($student, $tutor);
            $entityManager->persist($conversation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_conversation_show', ['id' => $conversation->getId()]);
    }

    #[Route('/messages/reservation/{id<\d+>}', name: 'app_message_reservation', methods: ['POST'])]
    public function startFromReservation(Reservation $reservation, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'message-reservation-'.$reservation->getId());
        $user = $this->requireUser();
        $tutor = $reservation->getTutor();
        if ($reservation->getStudent()->getId() !== $user->getId()
            && $tutor->getUser()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }
        $conversation = $entityManager->getRepository(Conversation::class)->findOneBy([
            'student' => $reservation->getStudent(),
            'tutor' => $tutor,
        ]);
        if (!$conversation) {
            $conversation = new Conversation($reservation->getStudent(), $tutor);
            $entityManager->persist($conversation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_conversation_show', ['id' => $conversation->getId()]);
    }

    #[Route('/messages/{id<\d+>}', name: 'app_conversation_show', methods: ['GET', 'POST'])]
    public function conversation(Conversation $conversation, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $isTutor = $conversation->getTutor()->getUser()->getId() === $user->getId();
        if (!$isTutor && $conversation->getStudent()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException('Nie jesteś uczestnikiem tej rozmowy.');
        }

        if ($request->isMethod('POST')) {
            $this->validateCsrf($request, 'conversation-'.$conversation->getId());
            $content = trim($request->request->getString('content'));
            if ($content === '' || mb_strlen($content) > 5000) {
                $this->addFlash('error', 'Wiadomość musi zawierać od 1 do 5000 znaków.');
            } else {
                $entityManager->persist(new Message($conversation, $user, $content));
                $recipient = $isTutor ? $conversation->getStudent() : $conversation->getTutor()->getUser();
                $entityManager->persist(new Notification($recipient, 'message.new', 'Nowa wiadomość', 'Otrzymano nową wiadomość.'));
                $entityManager->flush();
                return $this->redirectToRoute('app_conversation_show', ['id' => $conversation->getId()]);
            }
        }

        $changed = false;
        foreach ($conversation->getMessages() as $message) {
            if ($message->getSender()->getId() !== $user->getId() && $message->getReadAt() === null) {
                $message->markRead();
                $changed = true;
            }
        }
        if ($changed) {
            $entityManager->flush();
        }

        return $this->render('communication/conversation.html.twig', [
            'conversation' => $conversation,
            'messages' => $entityManager->getRepository(Message::class)->findBy(['conversation' => $conversation], ['createdAt' => 'ASC']),
        ]);
    }

    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        return $user;
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }
    }
}
