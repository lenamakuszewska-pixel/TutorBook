<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'recurring_booking')]
class RecurringBooking
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: TutorOffer::class)]
    #[ORM\JoinColumn(nullable: false)]
    private TutorOffer $offer;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $student;

    #[ORM\Column]
    private int $dayOfWeek;

    #[ORM\Column(type: 'time_immutable')]
    private \DateTimeImmutable $startTime;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $startDate;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(length: 20)]
    private string $status = 'active';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'recurringBooking', targetEntity: Reservation::class)]
    private Collection $reservations;

    public function __construct(TutorOffer $offer, User $student, int $dayOfWeek, \DateTimeImmutable $startTime, \DateTimeImmutable $startDate)
    {
        $this->offer = $offer;
        $this->student = $student;
        $this->dayOfWeek = $dayOfWeek;
        $this->startTime = $startTime;
        $this->startDate = $startDate;
        $this->createdAt = new \DateTimeImmutable();
        $this->reservations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getOffer(): TutorOffer { return $this->offer; }
    public function getStudent(): User { return $this->student; }
    public function getDayOfWeek(): int { return $this->dayOfWeek; }
    public function getStartTime(): \DateTimeImmutable { return $this->startTime; }
    public function getStartDate(): \DateTimeImmutable { return $this->startDate; }
    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(?\DateTimeImmutable $date): static { $this->endDate = $date; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }
    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection { return $this->reservations; }
    public function addReservationReference(Reservation $reservation): void { $this->reservations->add($reservation); }
}
