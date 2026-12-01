<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reservation')]
#[ORM\Index(name: 'idx_reservation_tutor_start', columns: ['tutor_id', 'start_at'])]
class Reservation
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';
    public const COMPLETED = 'completed';
    public const BLOCKING_STATUSES = [self::PENDING, self::CONFIRMED];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: TutorOffer::class)]
    #[ORM\JoinColumn(nullable: false)]
    private TutorOffer $offer;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $student;

    #[ORM\ManyToOne(targetEntity: TutorProfile::class)]
    #[ORM\JoinColumn(nullable: false)]
    private TutorProfile $tutor;

    #[ORM\Column]
    private \DateTimeImmutable $startAt;

    #[ORM\Column]
    private \DateTimeImmutable $endAt;

    #[ORM\Column(length: 20)]
    private string $lessonMode;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $price;

    #[ORM\Column]
    private int $durationMinutes;

    #[ORM\Column(length: 20)]
    private string $status = self::PENDING;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $studentNote = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $tutorNote = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $reminderSentAt = null;

    #[ORM\ManyToOne(targetEntity: RecurringBooking::class, inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?RecurringBooking $recurringBooking = null;

    #[ORM\OneToOne(mappedBy: 'reservation', targetEntity: Review::class)]
    private ?Review $review = null;

    /** @var Collection<int, ReservationStatusHistory> */
    #[ORM\OneToMany(mappedBy: 'reservation', targetEntity: ReservationStatusHistory::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $statusHistory;

    /** @var Collection<int, RescheduleRequest> */
    #[ORM\OneToMany(mappedBy: 'reservation', targetEntity: RescheduleRequest::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $rescheduleRequests;

    /** @var Collection<int, Notification> */
    #[ORM\OneToMany(mappedBy: 'reservation', targetEntity: Notification::class)]
    private Collection $notifications;

    /** @var Collection<int, Payment> */
    #[ORM\OneToMany(mappedBy: 'reservation', targetEntity: Payment::class)]
    private Collection $payments;

    public function __construct(TutorOffer $offer, User $student, \DateTimeImmutable $startAt)
    {
        $this->offer = $offer;
        $this->student = $student;
        $this->tutor = $offer->getTutor();
        $this->startAt = $startAt;
        $this->durationMinutes = $offer->getDurationMinutes();
        $this->endAt = $startAt->modify(sprintf('+%d minutes', $this->durationMinutes));
        $this->lessonMode = $offer->getLessonMode();
        $this->price = $offer->getPrice();
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
        $this->statusHistory = new ArrayCollection();
        $this->rescheduleRequests = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->payments = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getOffer(): TutorOffer { return $this->offer; }
    public function getStudent(): User { return $this->student; }
    public function getTutor(): TutorProfile { return $this->tutor; }
    public function getStartAt(): \DateTimeImmutable { return $this->startAt; }
    public function getEndAt(): \DateTimeImmutable { return $this->endAt; }
    public function getLessonMode(): string { return $this->lessonMode; }
    public function getPrice(): string { return $this->price; }
    public function getDurationMinutes(): int { return $this->durationMinutes; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; $this->updatedAt = new \DateTimeImmutable(); return $this; }
    public function getStudentNote(): ?string { return $this->studentNote; }
    public function setStudentNote(?string $note): static { $this->studentNote = $note; return $this; }
    public function getTutorNote(): ?string { return $this->tutorNote; }
    public function setTutorNote(?string $note): static { $this->tutorNote = $note; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function getReminderSentAt(): ?\DateTimeImmutable { return $this->reminderSentAt; }
    public function setReminderSentAt(?\DateTimeImmutable $date): static { $this->reminderSentAt = $date; return $this; }
    public function getRecurringBooking(): ?RecurringBooking { return $this->recurringBooking; }
    public function setRecurringBooking(?RecurringBooking $booking): static
    {
        $this->recurringBooking = $booking;
        $booking?->addReservationReference($this);
        return $this;
    }
    /** @return Collection<int, ReservationStatusHistory> */
    public function getStatusHistory(): Collection { return $this->statusHistory; }
    /** @return Collection<int, RescheduleRequest> */
    public function getRescheduleRequests(): Collection { return $this->rescheduleRequests; }
    public function getReview(): ?Review { return $this->review; }
    public function setReview(?Review $review): void { $this->review = $review; }
    /** @return Collection<int, Payment> */
    public function getPayments(): Collection { return $this->payments; }
    public function addPayment(Payment $payment): void { $this->payments->add($payment); }
    public function reschedule(\DateTimeImmutable $startAt): void
    {
        $this->startAt = $startAt;
        $this->endAt = $startAt->modify(sprintf('+%d minutes', $this->durationMinutes));
        $this->updatedAt = new \DateTimeImmutable();
    }
}
