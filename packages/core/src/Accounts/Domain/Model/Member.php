<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\Accounts\Domain\Event\MemberRegistered;
use Prospecter\Core\Accounts\Domain\Event\MemberReinstated;
use Prospecter\Core\Accounts\Domain\Event\MemberRemoved;
use Prospecter\Core\Accounts\Domain\Event\MemberRolesChanged;
use Prospecter\Core\Accounts\Domain\Event\PlatformsChanged;
use Prospecter\Core\Accounts\Domain\Event\RemindersChanged;
use Prospecter\Core\Accounts\Domain\Event\SecondFactorReset;
use Prospecter\Core\Accounts\Domain\Exception\AdministratorsOnly;
use Prospecter\Core\Accounts\Domain\Exception\LoginEmailTaken;
use Prospecter\Core\Accounts\Domain\Exception\MemberWithoutRole;
use Prospecter\Core\Accounts\Domain\Exception\NoSecondFactorToReset;
use Prospecter\Core\Accounts\Domain\Exception\OwnRemoval;
use Prospecter\Core\Accounts\Domain\Exception\OwnSecondFactorReset;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Port\SecondFactors;
use Prospecter\Core\Accounts\Domain\Rule\AdministrationRight;
use Prospecter\Core\Accounts\Domain\Rule\WorkingRole;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Aggregate root: a person who works in an account, with their roles. Their personal data live in PersonalData,
 * under their person id (ADR 0031). Authentication handles signing in with a login email (ADR 0032).
 */
final class Member implements ReleasesEvents
{
    use RecordsEvents;

    /** @var list<Role> */
    private array $roles;
    private Reminders $reminders;
    private Platforms $platforms;
    private ?\DateTimeImmutable $removedAt = null;

    private function __construct(
        private readonly MemberId $id,
        private readonly AccountId $accountId,
        private readonly ProfileId $personId,
        Role ...$roles,
    ) {
        $this->roles = array_values($roles);
        $this->reminders = Reminders::byDefault();
        $this->platforms = Platforms::none();
    }

    public static function register(MemberId $id, AccountId $accountId, ProfileId $personId, Role ...$roles): self
    {
        return new self($id, $accountId, $personId, ...$roles);
    }

    /**
     * An account's founder is its first member and has every role. The founder registers themselves.
     */
    public static function registerTheFounder(MemberId $id, AccountId $accountId, ProfileId $profile, \DateTimeImmutable $at): self
    {
        $founder = new self($id, $accountId, $profile, ...Role::cases());
        $founder->recordThat(new MemberRegistered($accountId, $id, $id, $profile, $at));

        return $founder;
    }

    /**
     * A super administrator attached the person's sign-up to an account that already uses Prospecter: the person joins
     * it, with their empty profile and the roles they work with. They register themselves, as a founder does.
     */
    public static function registerFromSignUp(AccountId $accountId, Newcomer $newcomer, \DateTimeImmutable $at): self
    {
        $member = new self($newcomer->id, $accountId, $newcomer->profile, ...self::signingInWith($newcomer->roles));
        $member->recordThat(new MemberRegistered($accountId, $newcomer->id, $newcomer->id, $newcomer->profile, $at));

        return $member;
    }

    /**
     * An administrator registers a colleague in their account. The colleague gets a profile of their own and the
     * roles they work with. Every member has the right to sign in.
     *
     * @throws AdministratorsOnly
     * @throws MemberWithoutRole
     */
    public static function registerBy(self $administrator, Newcomer $newcomer, \DateTimeImmutable $at): self
    {
        $administrator->ensureMayRegisterAMember();
        self::ensureAWorkingRoleAmong($newcomer->roles);

        $member = new self($newcomer->id, $administrator->accountId, $newcomer->profile, ...self::signingInWith($newcomer->roles));
        $member->recordThat(new MemberRegistered($administrator->accountId, $administrator->id, $newcomer->id, $newcomer->profile, $at));

        return $member;
    }

    /**
     * Only an administrator invites a person into the account, whoever signs in with the email they give.
     *
     * @throws AdministratorsOnly
     */
    public function ensureMayRegisterAMember(): void
    {
        $this->ensureAdministratorTo('register a member');
    }

    /**
     * @param list<Role> $roles
     */
    private static function ensureAWorkingRoleAmong(array $roles): void
    {
        if (!WorkingRole::isAmong(...$roles)) {
            throw MemberWithoutRole::noWorkingRole();
        }
    }

    /**
     * @param list<Role> $roles
     *
     * @return list<Role> the given roles and the right to sign in, each once, in the order of `Role`'s cases
     */
    private static function signingInWith(array $roles): array
    {
        return array_values(array_filter(Role::cases(), static fn (Role $role): bool => Role::User === $role || in_array($role, $roles, true)));
    }

    /**
     * An administrator changes the roles the member works with.
     *
     * @param list<Role> $roles
     */
    public function changeRolesBy(self $administrator, array $roles, \DateTimeImmutable $at): void
    {
        $this->ensureKnownTo($administrator);
        $administrator->ensureAdministratorTo('change a member\'s roles');
        self::ensureAWorkingRoleAmong($roles);
        $this->roles = self::signingInWith($roles);
        $this->recordThat(new MemberRolesChanged($this->accountId, $administrator->id, $this->id, array_map(static fn (Role $role): string => $role->value, $this->roles), $at));
    }

    /**
     * An administrator resets the second factor another member lost. The member signs in with their password alone
     * until they add a new one.
     *
     * @throws OwnSecondFactorReset
     * @throws NoSecondFactorToReset
     */
    public function resetSecondFactorBy(self $administrator, SecondFactors $secondFactors, \DateTimeImmutable $at): void
    {
        $this->ensureKnownTo($administrator);
        $administrator->ensureAdministratorTo('reset a member\'s second factor');
        $this->ensureNotTheirOwnSecondFactor($administrator);
        $this->ensureASecondFactorTurnedOnIn($secondFactors);
        $secondFactors->reset($this->id);
        $this->recordThat(new SecondFactorReset($this->accountId, $administrator->id, $this->id, $at));
    }

    /**
     * An administrator removes the member from the account. The member no longer signs in and leaves the team. What they
     * did stays theirs in the history.
     */
    public function removeBy(self $administrator, \DateTimeImmutable $at): void
    {
        $this->ensureKnownTo($administrator);
        $administrator->ensureAdministratorTo('remove a member');
        $this->ensureNotTheSameAs($administrator);
        $this->removedAt = $at;
        $this->recordThat(new MemberRemoved($this->accountId, $administrator->id, $this->id, $at));
    }

    /**
     * An administrator invites back a member they removed, with the roles the member works with from now on. The
     * administrator is checked first, so that nobody else learns whose email it is.
     *
     * @param list<Role> $roles
     *
     * @throws AdministratorsOnly
     * @throws LoginEmailTaken
     * @throws MemberWithoutRole
     */
    public function reinstateBy(self $administrator, array $roles, \DateTimeImmutable $at): void
    {
        $administrator->ensureMayRegisterAMember();
        $this->ensureRemovedFrom($administrator->accountId);
        self::ensureAWorkingRoleAmong($roles);
        $this->removedAt = null;
        $this->roles = self::signingInWith($roles);
        $this->recordThat(new MemberReinstated($this->accountId, $administrator->id, $this->id, array_map(static fn (Role $role): string => $role->value, $this->roles), $at));
    }

    /**
     * The member chooses whether they are reminded of their planned exchanges, and how long before.
     */
    public function changeReminders(Reminders $reminders, \DateTimeImmutable $at): void
    {
        $this->reminders = $reminders;
        $this->recordThat(new RemindersChanged($this->accountId, $this->id, $at));
    }

    /**
     * The member adds, orders or removes the prospecting platforms they open from the application.
     */
    public function changePlatforms(Platforms $platforms, \DateTimeImmutable $at): void
    {
        $this->platforms = $platforms;
        $this->recordThat(new PlatformsChanged($this->accountId, $this->id, $at));
    }

    public function id(): MemberId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    /**
     * Whether the member administers their account: they register its members, configure its clients, and change or
     * remove its logo.
     */
    public function administers(): bool
    {
        return AdministrationRight::isGrantedBy(...$this->roles);
    }

    /**
     * A member of another account is unknown, like the whole account (ADR 0088). So is a member removed from the
     * account.
     */
    private function ensureKnownTo(self $colleague): void
    {
        if (!$this->accountId->equals($colleague->accountId) || null !== $this->removedAt) {
            throw UnknownMember::identifiedBy($this->id);
        }
    }

    /**
     * Only a member removed from the account comes back to it. Anyone else who signs in with the email is refused.
     *
     * @throws LoginEmailTaken
     */
    private function ensureRemovedFrom(AccountId $account): void
    {
        if (null === $this->removedAt || !$this->accountId->equals($account)) {
            throw LoginEmailTaken::byAMember();
        }
    }

    private function ensureASecondFactorTurnedOnIn(SecondFactors $secondFactors): void
    {
        if (!$secondFactors->isOn($this->id)) {
            throw NoSecondFactorToReset::of($this->id);
        }
    }

    private function ensureNotTheSameAs(self $administrator): void
    {
        if ($this->id->equals($administrator->id)) {
            throw OwnRemoval::refused();
        }
    }

    private function ensureNotTheirOwnSecondFactor(self $administrator): void
    {
        if ($this->id->equals($administrator->id)) {
            throw OwnSecondFactorReset::refused();
        }
    }

    private function ensureAdministratorTo(string $intent): void
    {
        if (!$this->administers()) {
            throw AdministratorsOnly::because(sprintf('Only the account\'s administrators can %s', $intent));
        }
    }
}
