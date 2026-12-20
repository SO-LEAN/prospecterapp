<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Model\AccountIntent;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Rule\AccountPossibilities;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The account refuses an intent exactly when the rule does not offer it, as an organization does (ADR 0088).
 */
class AccountIntentsTest extends TestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    private const string MINE = '0190a1c0-0000-7000-8000-000000000001';
    private const string THEIRS = '0190a1c0-0000-7000-8000-000000000002';

    #[DataProvider('situations')]
    public function testAnIntentionIsRefusedExactlyWhenItIsNotOffered(AccountIntent $intent, string $memberAccount, Role $role, bool $hasLogo): void
    {
        $member = Member::register(new MemberId('0190a1c0-0000-7000-8000-0000000000aa'), new AccountId($memberAccount), new ProfileId('0190a1c0-0000-7000-8000-0000000000bb'), Role::User, $role);
        $account = $this->anAccount($hasLogo);
        $offered = in_array($intent, AccountPossibilities::given(self::MINE === $memberAccount, Role::Admin === $role, $hasLogo), true);

        $accepted = $this->isAccepted($intent, $account, $member);

        $this->assertSame($offered, $accepted);
        $this->assertSame($accepted, [] !== $account->releaseEvents(), 'an accepted intention records what happened, a refused one nothing');
    }

    /**
     * @return iterable<string, array{AccountIntent, string, Role, bool}>
     */
    public static function situations(): iterable
    {
        foreach (AccountIntent::cases() as $intent) {
            foreach (['member' => self::MINE, 'outsider' => self::THEIRS] as $who => $account) {
                foreach (['an administrator' => Role::Admin, 'a prospector' => Role::Prospector] as $role => $roleCase) {
                    foreach (['with a logo' => true, 'without a logo' => false] as $state => $hasLogo) {
                        yield sprintf('%s by %s %s, %s', $intent->name, $role, $who, $state) => [$intent, $account, $roleCase, $hasLogo];
                    }
                }
            }
        }
    }

    private function anAccount(bool $hasLogo): Account
    {
        $account = Account::open(new AccountId(self::MINE), new LegalIdentity('SOLEAN IT'), new \DateTimeImmutable(self::AT));

        if ($hasLogo) {
            $founder = Member::register(new MemberId('0190a1c0-0000-7000-8000-0000000000cc'), new AccountId(self::MINE), new ProfileId('0190a1c0-0000-7000-8000-0000000000dd'), Role::User, Role::Admin);
            $account->changeLogo($this->logo(), $founder, new \DateTimeImmutable(self::AT));
            $account->releaseEvents();
        }

        return $account;
    }

    private function isAccepted(AccountIntent $intent, Account $account, Member $by): bool
    {
        try {
            match ($intent) {
                AccountIntent::ReviseLegalIdentity => $account->reviseLegalIdentity(new LegalIdentity('SO-LEAN'), $by, new \DateTimeImmutable(self::AT)),
                AccountIntent::ChangeLogo => $account->changeLogo($this->logo(), $by, new \DateTimeImmutable(self::AT)),
                AccountIntent::RemoveLogo => $account->removeLogo($by, new \DateTimeImmutable(self::AT)),
                AccountIntent::Relocate => $account->relocateTo(new Address(city: 'Strasbourg'), null, $by, new \DateTimeImmutable(self::AT)),
                AccountIntent::RequireTwoFactor => $account->requireTwoFactor($by, new \DateTimeImmutable(self::AT)),
                AccountIntent::StopRequiringTwoFactor => $account->stopRequiringTwoFactor($by, new \DateTimeImmutable(self::AT)),
            };
        } catch (NotFound|NotPossibleInItsState|NotAllowed) {
            return false;
        }

        return true;
    }

    private function logo(): File
    {
        return new File('https://storage.test/logo.png', 'png', 1024);
    }
}
