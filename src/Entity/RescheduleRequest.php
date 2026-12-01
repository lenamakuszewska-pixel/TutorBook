<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reschedule_request')]
class RescheduleRequest
{
    public const PENDING = 'pending';
    public const ACCEPTED = 'accepted';
    public const REJECTED = 'rejected';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'rescheduleRequests', targetEntity: Reservation::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Reservation $reservation;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $requestedBy;

    #[ORM\Column]
    private \DateTimeImmutable $proposedStartAt;

    #[ORM\Column]
    private \DateTimeImmutable $proposedEndAt;

    #[ORM\Column(length: 20)]
    private string $status = self::PENDING;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    public function __construct(Reservation $reservation, User $requestedBy, \DateTimeImmutable $start, \DateTimeImmutable $end, ?string $message)
    {
        $this->reservation = $reservation;
        $this->requestedBy = $requestedBy;
        $this->proposedStartAt = $start;
        $this->proposedEndAt = $end;
        $this->message = $message;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getReservation(): Reservation { return $this->reservation; }
    public function getRequestedBy(): User { return $this->requestedBy; }
    public function getProposedStartAt(): \DateTimeImmutable { return $this->proposedStartAt; }
    public function getProposedEndAt(): \DateTimeImmutable { return $this->proposedEndAt; }
    public function getStatus(): string { return $this->status; }
    public function resolve(string $status): void { $this->status = $status; $this->resolvedAt = new \DateTimeImmutable(); }
    public function getMessage(): ?string { return $this->message; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
