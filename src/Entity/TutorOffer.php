<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'tutor_offer')]
class TutorOffer
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'offers', targetEntity: TutorProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private TutorProfile $tutor;

    #[ORM\ManyToOne(targetEntity: Subject::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Subject $subject;

    #[ORM\ManyToOne(targetEntity: EducationLevel::class)]
    #[ORM\JoinColumn(nullable: false)]
    private EducationLevel $educationLevel;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank]
    private string $title = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    #[Assert\Positive]
    private string $price = '0.00';

    #[ORM\Column]
    #[Assert\Positive]
    private int $durationMinutes = 60;

    #[ORM\Column(length: 20)]
    private string $lessonMode = 'online';

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(TutorProfile $tutor, Subject $subject, EducationLevel $level)
    {
        $this->tutor = $tutor;
        $this->subject = $subject;
        $this->educationLevel = $level;
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
        $tutor->addOffer($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getTutor(): TutorProfile { return $this->tutor; }
    public function getSubject(): Subject { return $this->subject; }
    public function setSubject(Subject $subject): static { $this->subject = $subject; $this->touch(); return $this; }
    public function getEducationLevel(): EducationLevel { return $this->educationLevel; }
    public function setEducationLevel(EducationLevel $level): static { $this->educationLevel = $level; $this->touch(); return $this; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = trim($title); $this->touch(); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; $this->touch(); return $this; }
    public function getPrice(): string { return $this->price; }
    public function setPrice(string|float $price): static { $this->price = number_format((float) $price, 2, '.', ''); $this->touch(); return $this; }
    public function getDurationMinutes(): int { return $this->durationMinutes; }
    public function setDurationMinutes(int $minutes): static { $this->durationMinutes = $minutes; $this->touch(); return $this; }
    public function getLessonMode(): string { return $this->lessonMode; }
    public function setLessonMode(string $mode): static { $this->lessonMode = $mode; $this->touch(); return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; $this->touch(); return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    private function touch(): void { $this->updatedAt = new \DateTimeImmutable(); }
}
