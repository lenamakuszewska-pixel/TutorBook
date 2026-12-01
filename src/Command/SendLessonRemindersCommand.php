<?php

namespace App\Command;

use App\Entity\Notification;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[AsCommand(name: 'app:reservations:send-reminders', description: 'Wysyła przypomnienia e-mail o lekcjach w ciągu 24 godzin.')]
final class SendLessonRemindersCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MailerInterface $mailer,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = new \DateTimeImmutable();
        $until = $now->modify('+24 hours');
        $reservations = $this->entityManager->createQueryBuilder()
            ->select('r', 'student', 'tutor', 'owner', 'offer', 'subject')
            ->from(Reservation::class, 'r')
            ->join('r.student', 'student')
            ->join('r.tutor', 'tutor')
            ->join('tutor.user', 'owner')
            ->join('r.offer', 'offer')
            ->join('offer.subject', 'subject')
            ->where('r.status = :status')
            ->andWhere('r.startAt > :now AND r.startAt <= :until')
            ->andWhere('r.reminderSentAt IS NULL')
            ->setParameter('status', Reservation::CONFIRMED)
            ->setParameter('now', $now)
            ->setParameter('until', $until)
            ->getQuery()
            ->getResult();

        foreach ($reservations as $reservation) {
            $time = $reservation->getStartAt()->format('d.m.Y H:i');
            $subject = 'Przypomnienie o lekcji: '.$reservation->getOffer()->getSubject()->getName();
            $body = sprintf('Przypominamy o lekcji dnia %s z korepetytorem %s.', $time, $reservation->getTutor()->getDisplayName());
            foreach ([$reservation->getStudent(), $reservation->getTutor()->getUser()] as $recipient) {
                $this->mailer->send((new Email())
                    ->to($recipient->getEmail())
                    ->subject($subject)
                    ->text($body));
                $this->entityManager->persist(new Notification(
                    $recipient,
                    'reservation.reminder',
                    $subject,
                    $body,
                    $reservation,
                ));
            }
            $reservation->setReminderSentAt($now);
            $this->entityManager->flush();
        }

        $output->writeln(sprintf('<info>Wysłano przypomnienia dla %d lekcji.</info>', count($reservations)));
        return Command::SUCCESS;
    }
}
