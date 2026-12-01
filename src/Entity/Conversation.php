<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'conversation')]
#[ORM\UniqueConstraint(name: 'uniq_conversation_pair', columns: ['student_id', 'tutor_id'])]
class Conversation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'student_id', nullable: false)]
    private User $student;

    #[ORM\ManyToOne(targetEntity: TutorProfile::class)]
    #[ORM\JoinColumn(name: 'tutor_id', nullable: false)]
    private TutorProfile $tutor;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Message> */
    #[ORM\OneToMany(mappedBy: 'conversation', targetEntity: Message::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $messages;

    public function __construct(User $student, TutorProfile $tutor)
    {
        $this->student = $student;
        $this->tutor = $tutor;
        $this->createdAt = new \DateTimeImmutable();
        $this->messages = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getStudent(): User { return $this->student; }
    public function getTutor(): TutorProfile { return $this->tutor; }
    /** @return Collection<int, Message> */
    public function getMessages(): Collection { return $this->messages; }
}
