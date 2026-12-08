<?php

namespace App\Tests\Security\Voter;

use App\Entity\EducationLevel;
use App\Entity\Reservation;
use App\Entity\Subject;
use App\Entity\TutorOffer;
use App\Entity\TutorProfile;
use App\Entity\User;
use App\Security\Voter\ReservationVoter;
use App\Security\Voter\TutorProfileVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class OwnershipVoterTest extends TestCase
{
    public function testTutorProfileEditIsRestrictedToOwnerExceptForAdmins(): void
    {
        $owner = new User();
        $profile = new TutorProfile($owner);
        $other = new User();
        $admin = (new User())->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $voter = new TutorProfileVoter();

        self::assertSame(Voter::ACCESS_GRANTED, $voter->vote($this->token($owner), $profile, [TutorProfileVoter::EDIT]));
        self::assertSame(Voter::ACCESS_DENIED, $voter->vote($this->token($other), $profile, [TutorProfileVoter::EDIT]));
        self::assertSame(Voter::ACCESS_GRANTED, $voter->vote($this->token($admin), $profile, [TutorProfileVoter::EDIT]));
    }

    public function testReservationParticipantPolicyIncludesBothPartiesAndKeepsStudentOnlyPolicy(): void
    {
        [$reservation, $student, $tutor] = $this->reservation();
        $other = new User();
        $voter = new ReservationVoter();

        self::assertSame(Voter::ACCESS_GRANTED, $voter->vote($this->token($student), $reservation, [ReservationVoter::PARTICIPANT]));
        self::assertSame(Voter::ACCESS_GRANTED, $voter->vote($this->token($tutor), $reservation, [ReservationVoter::PARTICIPANT]));
        self::assertSame(Voter::ACCESS_DENIED, $voter->vote($this->token($other), $reservation, [ReservationVoter::PARTICIPANT]));
        self::assertSame(Voter::ACCESS_GRANTED, $voter->vote($this->token($student), $reservation, [ReservationVoter::STUDENT]));
        self::assertSame(Voter::ACCESS_DENIED, $voter->vote($this->token($tutor), $reservation, [ReservationVoter::STUDENT]));
    }

    public function testReservationAdminOverrideAppliesToBothAttributes(): void
    {
        [$reservation] = $this->reservation();
        $admin = (new User())->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $voter = new ReservationVoter();

        self::assertSame(Voter::ACCESS_GRANTED, $voter->vote($this->token($admin), $reservation, [ReservationVoter::PARTICIPANT]));
        self::assertSame(Voter::ACCESS_GRANTED, $voter->vote($this->token($admin), $reservation, [ReservationVoter::STUDENT]));
    }

    private function reservation(): array
    {
        $student = new User();
        $tutor = new User();
        $profile = new TutorProfile($tutor);
        $offer = new TutorOffer($profile, new Subject(), new EducationLevel());

        return [new Reservation($offer, $student, new \DateTimeImmutable('tomorrow')), $student, $tutor];
    }

    private function token(User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}
