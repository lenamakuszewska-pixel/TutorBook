<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'tutor_profile')]
class TutorProfile
{
    public const VERIFICATION_PENDING = 'pending';
    public const VERIFICATION_APPROVED = 'approved';
    public const VERIFICATION_REJECTED = 'rejected';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'tutorProfile', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    private string $displayName = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $description = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $education = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $city = null;

    #[ORM\Column]
    private bool $onlineAvailable = true;

    #[ORM\Column]
    private bool $onsiteAvailable = false;

    #[ORM\Column(length: 20)]
    private string $verificationStatus = self::VERIFICATION_APPROVED;

    #[ORM\Column]
    private bool $public = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, TutorOffer> */
    #[ORM\OneToMany(mappedBy: 'tutor', targetEntity: TutorOffer::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $offers;

    /** @var Collection<int, Availability> */
    #[ORM\OneToMany(mappedBy: 'tutor', targetEntity: Availability::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $availabilities;

    /** @var Collection<int, AvailabilityException> */
    #[ORM\OneToMany(mappedBy: 'tutor', targetEntity: AvailabilityException::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $exceptions;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->displayName = $user->getFullName();
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
        $this->offers = new ArrayCollection();
        $this->availabilities = new ArrayCollection();
        $this->exceptions = new ArrayCollection();
        $user->setTutorProfile($this);
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getDisplayName(): string { return $this->displayName; }
    public function setDisplayName(string $displayName): static { $this->displayName = trim($displayName); $this->touch(); return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = trim($description); $this->touch(); return $this; }
    public function getEducation(): ?string { return $this->education; }
    public function setEducation(?string $education): static { $this->education = $education; $this->touch(); return $this; }
    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $city): static { $this->city = $city; $this->touch(); return $this; }
    public function isOnlineAvailable(): bool { return $this->onlineAvailable; }
    public function setOnlineAvailable(bool $value): static { $this->onlineAvailable = $value; return $this; }
    public function isOnsiteAvailable(): bool { return $this->onsiteAvailable; }
    public function setOnsiteAvailable(bool $value): static { $this->onsiteAvailable = $value; return $this; }
    public function getVerificationStatus(): string { return $this->verificationStatus; }
    public function setVerificationStatus(string $status): static { $this->verificationStatus = $status; return $this; }
    public function isPublic(): bool { return $this->public; }
    public function setPublic(bool $public): static { $this->public = $public; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    /** @return Collection<int, TutorOffer> */
    public function getOffers(): Collection { return $this->offers; }
    /** @return Collection<int, Availability> */
    public function getAvailabilities(): Collection { return $this->availabilities; }
    /** @return Collection<int, AvailabilityException> */
    public function getExceptions(): Collection { return $this->exceptions; }
    public function addOffer(TutorOffer $offer): void { $this->offers->add($offer); }
    public function addAvailability(Availability $availability): void { $this->availabilities->add($availability); }
    public function addException(AvailabilityException $exception): void { $this->exceptions->add($exception); }

    private function touch(): void { $this->updatedAt = new \DateTimeImmutable(); }
}
