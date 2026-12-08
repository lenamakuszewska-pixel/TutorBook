<?php

namespace App\Security\Voter;

use App\Entity\Reservation;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

final class ReservationVoter extends Voter
{
    public const PARTICIPANT = 'RESERVATION_PARTICIPANT';
    public const STUDENT = 'RESERVATION_STUDENT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::PARTICIPANT, self::STUDENT], true)
            && $subject instanceof Reservation;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token,  $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        $isStudent = $this->sameUser($user, $subject->getStudent());
        if ($attribute === self::STUDENT) {
            return $isStudent;
        }

        return $isStudent || $this->sameUser($user, $subject->getTutor()->getUser());
    }

    private function sameUser(User $first, User $second): bool
    {
        return $first === $second
            || ($first->getId() !== null && $second->getId() !== null && $first->getId() === $second->getId());
    }
}
