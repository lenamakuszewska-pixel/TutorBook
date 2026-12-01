<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'availability')]
class Availability
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'availabilities', targetEntity: TutorProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private TutorProfile $tutor;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 7)]
    private int $dayOfWeek;

    #[ORM\Column(type: 'time_immutable')]
    private \DateTimeImmutable $startTime;

    #[ORM\Column(type: 'time_immutable')]
    private \DateTimeImmutable $endTime;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $validFrom = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $validTo = null;

    #[ORM\Column]
    private bool $active = true;

    public function __construct(TutorProfile $tutor, int $dayOfWeek, \DateTimeImmutable $startTime, \DateTimeImmutable $endTime)
    {
        $this->tutor = $tutor;
        $this->dayOfWeek = $dayOfWeek;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $tutor->addAvailability($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getTutor(): TutorProfile { return $this->tutor; }
    public function getDayOfWeek(): int { return $this->dayOfWeek; }
    public function getStartTime(): \DateTimeImmutable { return $this->startTime; }
    public function getEndTime(): \DateTimeImmutable { return $this->endTime; }
    public function getValidFrom(): ?\DateTimeImmutable { return $this->validFrom; }
    public function setValidFrom(?\DateTimeImmutable $date): static { $this->validFrom = $date; return $this; }
    public function getValidTo(): ?\DateTimeImmutable { return $this->validTo; }
    public function setValidTo(?\DateTimeImmutable $date): static { $this->validTo = $date; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
}
