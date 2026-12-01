<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reservation_status_history')]
class ReservationStatusHistory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'statusHistory', targetEntity: Reservation::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Reservation $reservation;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $oldStatus;

    #[ORM\Column(length: 20)]
    private string $newStatus;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $changedBy;

    #[ORM\Column]
    private \DateTimeImmutable $changedAt;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    public function __construct(Reservation $reservation, ?string $oldStatus, string $newStatus, User $changedBy, ?string $comment = null)
    {
        $this->reservation = $reservation;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
        $this->changedBy = $changedBy;
        $this->comment = $comment;
        $this->changedAt = new \DateTimeImmutable();
    }
}
