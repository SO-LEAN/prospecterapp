<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\Member\ChangeAMembersRoles\ChangeAMembersRoles;
use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\Accounts\Application\Member\RegisterAMember\RegisterAMember;
use Prospecter\Core\Accounts\Application\Member\RemoveAMember\RemoveAMember;
use Prospecter\Core\Accounts\Application\Member\RequestMyEmailChange\RequestMyEmailChange;
use Prospecter\Core\Accounts\Application\Member\ResetAMembersSecondFactor\ResetAMembersSecondFactor;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\PersonalData\Application\Profile\GiveTheProfileItsLoginEmail\GiveTheProfileItsLoginEmail;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;
use Tests\Core\Double\StateOf;

/**
 * An account's members: who registers them, with which roles and under which profile.
 */
final class MemberContext implements Context
{
    use SharesTheScenario;

    private ?MyTeam $team = null;

    #[Given(':name est administrateur de :account')]
    public function anAdministrator(string $name, string $account): void
    {
        $this->scenario->aMemberOf($name, $account, ...Role::cases());
    }

    #[When('j\'inscris :name à mon compte :')]
    public function iRegisterAMember(string $name, TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $member = $this->application->newIdentity();
        $profile = $this->application->newIdentity();
        $loginEmail = $values['e-mail de connexion'] ?? sprintf('%s@exemple.fr', strtolower($name));
        $this->theNewcomerSignsInWith($member, $values['e-mail de connexion'] ?? null);
        $this->application->dispatch(new RegisterAMember($this->application->signedIn(), $member, $profile, $loginEmail, Vocabulary::roles($values['rôles']), $this->application->now()));

        if (null === $this->application->refusal()) {
            $this->scenario->rememberMember($name, new MemberId($member));
            $this->scenario->rememberPerson($name, new PersonId($profile));
        }
    }

    /**
     * Invites whoever signs in with the email, as the team's screen does. Authentication keeps the email of a newcomer
     * before Accounts registers them, as the API does.
     */
    #[When('j\'invite :loginEmail à mon compte :')]
    public function iInvite(string $loginEmail, TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $newcomer = $this->application->newIdentity();

        if (null === $this->application->loginEmails->holderOf(new Email($loginEmail))) {
            $this->theNewcomerSignsInWith($newcomer, $loginEmail);
        }

        $this->application->dispatch(new RegisterAMember($this->application->signedIn(), $newcomer, $this->application->newIdentity(), $loginEmail, Vocabulary::roles($values['rôles']), $this->application->now()));
    }

    #[Given(':name a activé un second facteur')]
    public function heTurnedASecondFactorOn(string $name): void
    {
        $this->application->secondFactors->turnOn($this->scenario->memberIdOf($name));
    }

    #[When('je réinitialise le second facteur de :name')]
    public function iResetTheSecondFactorOf(string $name): void
    {
        $this->application->dispatch(new ResetAMembersSecondFactor($this->application->signedIn(), $this->scenario->memberIdOf($name)->value, $this->application->now()));
    }

    #[Then(':name active un nouveau second facteur à sa prochaine connexion')]
    public function heAddsANewSecondFactorAtHisNextSignIn(string $name): void
    {
        Expect::that($this->application->secondFactors->wasReset($this->scenario->memberIdOf($name)), sprintf('The second factor of %s was expected to be reset', $name));
    }

    #[Then('le second facteur de :name reste le même')]
    public function hisSecondFactorStaysTheSame(string $name): void
    {
        Expect::that(!$this->application->secondFactors->wasReset($this->scenario->memberIdOf($name)), sprintf('The second factor of %s was expected to stay', $name));
    }

    #[Given('j\'ai retiré :name du compte')]
    #[When('je retire :name du compte')]
    public function iRemoveAMember(string $name): void
    {
        $this->application->dispatch(new RemoveAMember($this->application->signedIn(), $this->scenario->memberIdOf($name)->value, $this->application->now()));
    }

    #[Then('aucune réaction au retrait n\'échoue')]
    public function noReactionToTheRemovalFails(): void
    {
        Expect::same([], array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $this->application->events->failuresOf(MemberRemoved::class)));
    }

    /**
     * A person whose sign-up opened no account yet, or was refused: authentication knows their email under the sign-up's
     * id, which names no member.
     */
    #[Given('une personne qui n\'est membre d\'aucun compte se connecte avec :loginEmail')]
    public function aPersonWhoIsNoMemberSignsInWith(string $loginEmail): void
    {
        $this->application->loginEmails->signsInWith(new MemberId($this->application->newIdentity()), new Email($loginEmail));
    }

    #[When('je donne à :name les rôles :roles')]
    public function iGiveTheRoles(string $name, string $roles): void
    {
        $this->application->dispatch(new ChangeAMembersRoles($this->application->signedIn(), $this->scenario->memberIdOf($name)->value, Vocabulary::roles('' === $roles ? null : $roles), $this->application->now()));
    }

    #[Given(':name se connecte avec :loginEmail')]
    public function aMemberSignsInWith(string $name, string $loginEmail): void
    {
        $this->application->loginEmails->signsInWith($this->scenario->memberNamed($name)->id(), new Email($loginEmail));
    }

    #[When('je demande à changer mon e-mail pour :email')]
    public function iRequestAnEmailChange(string $email): void
    {
        $this->application->dispatch(new RequestMyEmailChange($this->application->signedIn(), $email));
    }

    #[Then('un code de vérification est envoyé à :email')]
    public function aVerificationCodeIsSentTo(string $email): void
    {
        Expect::same([$email], array_map(static fn (Email $sentTo): string => $sentTo->value, $this->application->loginEmailVerifications->codesSentFor(new MemberId($this->application->signedIn()))));
    }

    #[Then('aucun code de vérification n\'est envoyé')]
    public function noVerificationCodeIsSent(): void
    {
        Expect::same([], $this->application->loginEmailVerifications->codesSentFor(new MemberId($this->application->signedIn())));
    }

    #[Then(':name se connecte toujours avec :email')]
    public function stillSignsInWith(string $name, string $email): void
    {
        Expect::same($email, $this->application->loginEmails->of($this->scenario->memberNamed($name)->id())?->value);
    }

    #[When('le profil de :name reçoit son e-mail de connexion')]
    public function theProfileReceivesTheLoginEmail(string $name): void
    {
        $member = $this->scenario->memberNamed($name);
        $this->application->dispatch(new GiveTheProfileItsLoginEmail(
            memberId: $member->id()->value,
            profileId: $this->scenario->profileOf($member)->value,
            executedAt: $this->application->now(),
        ));
    }

    #[When('je consulte mon équipe')]
    public function iViewMyTeam(): void
    {
        $this->team = $this->application->viewMyTeam();
    }

    #[Then('mon équipe est :')]
    public function myTeamIs(TableNode $table): void
    {
        $team = Expect::present($this->team, sprintf('My team was expected, got: %s', $this->application->refusal()?->getMessage()));

        Expect::same($table->getColumnsHash(), array_map(fn (Teammate $teammate): array => [
            'membre' => $this->scenario->nameOfMember(new MemberId($teammate->memberId)),
            'rôles' => implode(', ', $teammate->roles),
        ], $team->members));
    }

    #[Then('je peux sur mon équipe :')]
    public function iMayOnMyTeam(TableNode $table): void
    {
        $team = Expect::present($this->team, 'My team was expected');
        Expect::same($table->getColumn(0), Vocabulary::describeIntents($team->teamIntentsOf($this->scenario->me()->id()->value)));
    }

    #[Then('je ne peux rien sur mon équipe')]
    public function iMayDoNothingOnMyTeam(): void
    {
        Expect::same([], Expect::present($this->team, 'My team was expected')->teamIntentsOf($this->scenario->me()->id()->value));
    }

    #[Then('je peux sur les membres de mon équipe :')]
    public function iMayOnTheTeammates(TableNode $table): void
    {
        $team = Expect::present($this->team, 'My team was expected');

        Expect::same($table->getColumnsHash(), array_map(fn (Teammate $teammate): array => [
            'membre' => $this->scenario->nameOfMember(new MemberId($teammate->memberId)),
            'gestes' => implode(', ', Vocabulary::describeIntents($team->intentsOn($teammate, $this->scenario->me()->id()->value))),
        ], $team->members));
    }

    #[Then('je ne peux rien sur les membres de mon équipe')]
    public function iMayDoNothingOnMyTeammates(): void
    {
        $team = Expect::present($this->team, 'My team was expected');

        Expect::same([], array_merge(...array_map(fn (Teammate $teammate): array => $team->intentsOn($teammate, $this->scenario->me()->id()->value), $team->members)));
    }

    #[Then(':name est membre de :account avec les rôles :roles')]
    public function aMemberWithTheRoles(string $name, string $account, string $roles): void
    {
        $member = $this->scenario->memberNamed($name);

        Expect::same($account, $this->scenario->nameOf($member->accountId()));
        Expect::same($roles, implode(', ', array_map(static fn (Role $role): string => $role->value, StateOf::the($member)->listOf('roles', Role::class))));
    }

    #[Then(':name est dans l\'équipe de :account')]
    public function isInTheTeam(string $name, string $account): void
    {
        Expect::that(array_any($this->teamOf($account), fn (MemberId $member): bool => $member->equals($this->scenario->memberIdOf($name))), sprintf('%s was expected in the team of %s', $name, $account));
    }

    #[Then(':name n\'est pas dans l\'équipe de :account')]
    public function isNotInTheTeam(string $name, string $account): void
    {
        Expect::that(!array_any($this->teamOf($account), fn (MemberId $member): bool => $member->equals($this->scenario->memberIdOf($name))), sprintf('%s was not expected in the team of %s', $name, $account));
    }

    #[Then('le refus dit que le membre :name est inconnu')]
    public function theRefusalSaysTheMemberIsUnknown(string $name): void
    {
        Expect::same([ErrorType::NotFound, sprintf('Member %s not found', $this->scenario->memberIdOf($name))], [$this->application->refusal()?->type, $this->application->refusal()?->getMessage()]);
    }

    #[Then('le refus dit que :name n\'a pas de second facteur à réinitialiser')]
    public function theRefusalSaysThereIsNoSecondFactorToReset(string $name): void
    {
        $refusal = $this->application->refusal();

        Expect::same(
            [ErrorType::NotPossibleInItsState, 'noSecondFactorToReset', 'The member has no second factor to reset', UseCaseRefused::WHOLE_REQUEST, ['member' => (string) $this->scenario->memberIdOf($name)]],
            [$refusal?->type, $refusal?->reason, $refusal?->getMessage(), $refusal?->field, $refusal?->context],
        );
    }

    #[Then('le refus dit que le membre :name est retiré du compte')]
    public function theRefusalSaysTheMemberIsRemoved(string $name): void
    {
        $refusal = $this->application->refusal();

        Expect::same(
            [ErrorType::NotAllowed, 'removedMember', 'The member was removed from the account', UseCaseRefused::WHOLE_REQUEST, ['member' => (string) $this->scenario->memberIdOf($name)]],
            [$refusal?->type, $refusal?->reason, $refusal?->getMessage(), $refusal?->field, $refusal?->context],
        );
    }

    #[Then(':name a le droit aux données personnelles')]
    public function readsPersonalData(string $name): void
    {
        Expect::same(true, $this->hasThePersonalDataRight($name));
    }

    #[Then(':name n\'a pas le droit aux données personnelles')]
    public function readsNoPersonalData(string $name): void
    {
        Expect::same(false, $this->hasThePersonalDataRight($name));
    }

    #[Then('le profil de :name est :')]
    public function theProfileOf(string $name, TableNode $table): void
    {
        $profile = $this->application->persons->get($this->scenario->profileOf($this->scenario->memberNamed($name)));

        Expect::describes(Vocabulary::rows($table), [
            'prénom' => (string) StateOf::the($profile)->object('name', PersonName::class)->firstName,
            'nom' => (string) StateOf::the($profile)->object('name', PersonName::class)->lastName,
            'e-mail' => (string) $profile->contactDetails()->email,
        ]);
    }

    #[Then('le profil de :name n\'est pas celui de :other')]
    public function theProfilesDiffer(string $name, string $other): void
    {
        Expect::that(!$this->scenario->profileOf($this->scenario->memberNamed($name))->equals($this->scenario->profileOf($this->scenario->memberNamed($other))), sprintf('%s and %s share a profile', $name, $other));
    }

    /**
     * Authentication keeps the newcomer's login email before Accounts registers them, as the API does.
     */
    private function theNewcomerSignsInWith(string $member, ?string $loginEmail): void
    {
        if (null !== $loginEmail) {
            $this->application->loginEmails->signsInWith(new MemberId($member), new Email($loginEmail));
        }
    }

    /**
     * @return list<MemberId> the members the account lists, as its team shows them
     */
    private function teamOf(string $account): array
    {
        return array_map(static fn (Member $member): MemberId => $member->id(), $this->application->database->membersOf($this->scenario->accountIdOf($account)->value));
    }

    /**
     * Reads the right as the other contexts learn it, through the query that Accounts publishes.
     */
    private function hasThePersonalDataRight(string $name): bool
    {
        $id = $this->scenario->memberNamed($name)->id()->value;

        return $this->application->viewMembers(new ViewMembers([$id]))[$id]->readsPersonalData ?? false;
    }
}
