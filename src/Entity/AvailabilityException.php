<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'availability_exception')]
class AvailabilityException
{
    public const BLOCK = 'block';
    public const EXTRA = 'extra';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'exceptions', targetEntity: TutorProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private TutorProfile $tutor;

    #[ORM\Column]
    private \DateTimeImmutable $startAt;

    #[ORM\Column]
    private \DateTimeImmutable $endAt;

    #[ORM\Column(length: 20)]
    private string $exceptionType;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(TutorProfile $tutor, \DateTimeImmutable $startAt, \DateTimeImmutable $endAt, string $type)
    {
        $this->tutor = $tutor;
        $this->startAt = $startAt;
        $this->endAt = $endAt;
        $this->exceptionType = $type;
        $this->createdAt = new \DateTimeImmutable();
        $tutor->addException($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getTutor(): TutorProfile { return $this->tutor; }
    public function getStartAt(): \DateTimeImmutable { return $this->startAt; }
    public function getEndAt(): \DateTimeImmutable { return $this->endAt; }
    public function getExceptionType(): string { return $this->exceptionType; }
    public function getReason(): ?string { return $this->reason; }
    public function setReason(?string $reason): static { $this->reason = $reason; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
