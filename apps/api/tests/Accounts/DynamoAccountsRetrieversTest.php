<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use App\Accounts\Persistence\AccountsKeys;
use App\Accounts\Persistence\DynamoMemberRepository;
use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatform;
use Prospecter\Core\Accounts\Application\Port\MemberRetriever;
use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Application\Port\MyPlatformsRetriever;
use Prospecter\Core\Accounts\Application\Port\MyRemindersRetriever;
use Prospecter\Core\Accounts\Application\Port\MyTeamRetriever;
use Prospecter\Core\Accounts\Domain\Exception\RemovedMember;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Platforms;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\ReminderDelay;
use Prospecter\Core\Accounts\Domain\Model\Reminders;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Repository\AccountRepository;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;
use Tests\App\Base\ApiTestCase;

/**
 * My account and a member as the other contexts know them, read from the items the repositories write,
 * without restoring them, with what the rules of Accounts answer (ADR 0088).
 */
class DynamoAccountsRetrieversTest extends ApiTestCase
{
    public function testMyAccountTellsWhoIAmAndWhatIMayChangeOfMyOrganization(): void
    {
        $account = $this->anAccount();
        $me = $this->aMemberOf($account, Role::User, Role::Prospector);

        $myAccount = self::service(MyAccountRetriever::class)->of($me->id());

        $this->assertSame([$me->id()->value, $account->id()->value, Typed::object(Hydrator::stateOf($me)['personId'], ProfileId::class)->value], [$myAccount->memberId, $myAccount->accountId, $myAccount->personId]);
        $this->assertSame(['ROLE_USER', 'ROLE_PROSPECTOR'], $myAccount->roles);
        $this->assertSame(['SOLEAN IT', 'Strasbourg'], [$myAccount->organizationCorporateName, $myAccount->organizationCity]);
        $this->assertSame(['ReviseLegalIdentity', 'Relocate'], $myAccount->accountIntents);
    }

    public function testMyAccountOffersItsAdministratorToChangeTheLogo(): void
    {
        $account = $this->anAccount();
        $me = $this->aMemberOf($account, Role::User, Role::Admin);

        $myAccount = self::service(MyAccountRetriever::class)->of($me->id());

        $this->assertSame(['ReviseLegalIdentity', 'ChangeLogo', 'Relocate', 'RequireTwoFactor', 'StopRequiringTwoFactor'], $myAccount->accountIntents);
    }

    public function testMyAccountTellsWhetherItsMembersSignInWithASecondFactor(): void
    {
        $account = $this->anAccount();
        $me = $this->aMemberOf($account, Role::User, Role::Admin);
        $account->requireTwoFactor($me, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(AccountRepository::class)->save($account);

        $myAccount = self::service(MyAccountRetriever::class)->of($me->id());

        $this->assertTrue($myAccount->twoFactorRequired);
    }

    public function testAnAccountRestoredStillRequiresASecondFactor(): void
    {
        $account = $this->anAccount();
        $account->requireTwoFactor($this->aMemberOf($account, Role::User, Role::Admin), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(AccountRepository::class)->save($account);

        $restored = self::service(AccountRepository::class)->get($account->id());

        $this->assertTrue(Hydrator::stateOf($restored)['twoFactorRequired']);
    }

    public function testAnAccountNeverAskedForASecondFactor(): void
    {
        $account = $this->anAccount();
        $me = $this->aMemberOf($account, Role::User, Role::Prospector);

        $myAccount = self::service(MyAccountRetriever::class)->of($me->id());

        $this->assertFalse($myAccount->twoFactorRequired);
    }

    public function testAnAccountWrittenBeforeTheRequirementDoesNotRequireASecondFactor(): void
    {
        $account = $this->anAccount();
        $me = $this->aMemberOf($account, Role::User, Role::Prospector);
        $this->writtenBeforeTheRequirement($account);

        $myAccount = self::service(MyAccountRetriever::class)->of($me->id());

        $this->assertFalse($myAccount->twoFactorRequired);
    }

    public function testAnAccountWrittenBeforeTheRequirementIsRestoredWithoutIt(): void
    {
        $account = $this->anAccount();
        $this->writtenBeforeTheRequirement($account);

        $restored = self::service(AccountRepository::class)->get($account->id());

        $this->assertFalse(Hydrator::stateOf($restored)['twoFactorRequired']);
    }

    public function testAMemberNeverRegisteredHasNoAccount(): void
    {
        $this->expectException(UnknownMember::class);

        self::service(MyAccountRetriever::class)->of(new MemberId(self::newIdentity()));
    }

    public function testARemovedMemberIsRefusedAsRemoved(): void
    {
        $account = $this->anAccount();
        $removed = $this->removedFrom($account);

        try {
            self::service(MyAccountRetriever::class)->of($removed->id());
            $this->fail('A removed member was given their account');
        } catch (RemovedMember $refusal) {
            $this->assertSame(['The member was removed from the account', ['member' => $removed->id()->value]], [$refusal->getMessage(), $refusal->context]);
        }
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('rights')]
    public function testAMemberReadsThePersonalDataWithTheRightOrAsAnAdministrator(array $roles, bool $readsPersonalData): void
    {
        $account = $this->anAccount();
        $member = $this->aMemberOf($account, ...$roles);

        $published = self::service(MemberRetriever::class)->ofIds([$member->id()])[$member->id()->value];

        $this->assertSame([$member->id()->value, $account->id()->value, Typed::object(Hydrator::stateOf($member)['personId'], ProfileId::class)->value, $readsPersonalData], [$published->id, $published->accountId, $published->personId, $published->readsPersonalData]);
    }

    public function testTheMembersAreReadInOneBatchTheUnknownOnesAbsent(): void
    {
        $account = $this->anAccount();
        $member = $this->aMemberOf($account, Role::User, Role::Prospector);
        $unknown = new MemberId(self::newIdentity());

        $members = self::service(MemberRetriever::class)->ofIds([$member->id(), $unknown]);

        $this->assertSame([$member->id()->value], array_keys($members));
    }

    public function testAMemberIsReadWithTheCorporateNameOfTheirAccount(): void
    {
        $account = $this->anAccount();
        $member = $this->aMemberOf($account, Role::User, Role::Prospector);

        $published = self::service(MemberRetriever::class)->ofIds([$member->id()])[$member->id()->value];

        $this->assertSame('SOLEAN IT', $published->accountName);
    }

    public function testTheRemindersOfAMemberAreReadAsTheyWereChanged(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $member->changeReminders(new Reminders(false, ReminderDelay::HalfAnHour), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(MemberRepository::class)->save($member);

        $reminders = self::service(MyRemindersRetriever::class)->of($member->id());

        $this->assertSame([false, 30], [$reminders->enabled, $reminders->minutesBefore]);
        $this->assertEquals(new Reminders(false, ReminderDelay::HalfAnHour), Hydrator::stateOf(self::service(MemberRepository::class)->get($member->id()))['reminders']);
    }

    public function testAMemberWrittenBeforeTheRemindersHasThoseByDefault(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $this->forgetThe('reminders', $member);

        $reminders = self::service(MyRemindersRetriever::class)->of($member->id());

        $this->assertSame([true, 10], [$reminders->enabled, $reminders->minutesBefore]);
        $this->assertEquals(Reminders::byDefault(), Hydrator::stateOf(self::service(MemberRepository::class)->get($member->id()))['reminders']);
    }

    public function testThePlatformsOfAMemberAreReadAsTheyWereChanged(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $member->changePlatforms(Platforms::at(['https://www.malt.fr/', 'collective.work']), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(MemberRepository::class)->save($member);

        $platforms = self::service(MyPlatformsRetriever::class)->of($member->id());

        $this->assertEquals([new MyPlatform('https://www.malt.fr/', 'malt.fr'), new MyPlatform('https://collective.work', 'collective.work')], $platforms->platforms);
        $this->assertEquals(Platforms::at(['https://www.malt.fr/', 'collective.work']), Hydrator::stateOf(self::service(MemberRepository::class)->get($member->id()))['platforms']);
    }

    public function testAMemberWrittenBeforeThePlatformsHasNone(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $this->forgetThe('platforms', $member);

        $platforms = self::service(MyPlatformsRetriever::class)->of($member->id());

        $this->assertSame([], $platforms->platforms);
        $this->assertEquals(Platforms::none(), Hydrator::stateOf(self::service(MemberRepository::class)->get($member->id()))['platforms']);
    }

    public function testTheLanguageOfAMemberIsReadAsTheyChoseIt(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $member->changeLanguage(Language::English, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(MemberRepository::class)->save($member);

        $myAccount = self::service(MyAccountRetriever::class)->of($member->id());

        $this->assertSame('en', $myAccount->language);
        $this->assertSame(Language::English, Hydrator::stateOf(self::service(MemberRepository::class)->get($member->id()))['language']);
    }

    public function testAMemberSavedBeforeLanguagesHasNone(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $this->forgetThe('language', $member);

        $myAccount = self::service(MyAccountRetriever::class)->of($member->id());

        $this->assertNull($myAccount->language);
        $this->assertNull(Hydrator::stateOf(self::service(MemberRepository::class)->get($member->id()))['language']);
    }

    public function testAMemberIsPublishedInTheLanguageTheyChose(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $member->changeLanguage(Language::English, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(MemberRepository::class)->save($member);

        $published = self::service(MemberRetriever::class)->ofIds([$member->id()])[$member->id()->value];

        $this->assertSame('en', $published->language);
    }

    public function testAMemberWhoChoseNoLanguageIsPublishedInFrench(): void
    {
        $member = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $this->forgetThe('language', $member);

        $published = self::service(MemberRetriever::class)->ofIds([$member->id()])[$member->id()->value];

        $this->assertSame('fr', $published->language);
    }

    public function testMyTeamIsTheMembersOfMyAccountInTheOrderTheyWereRegistered(): void
    {
        $account = $this->anAccount();
        $administrator = $this->aMemberOf($account, Role::User, Role::Prospector, Role::PersonalData, Role::Admin);
        $me = $this->aMemberOf($account, Role::User, Role::Prospector);
        $this->aMemberOf($this->anAccount(), Role::User, Role::Admin);

        $team = self::service(MyTeamRetriever::class)->of($me->id());

        $this->assertEquals([
            new Teammate($administrator->id()->value, Typed::object(Hydrator::stateOf($administrator)['personId'], ProfileId::class)->value, ['ROLE_USER', 'ROLE_PROSPECTOR', 'ROLE_PERSONAL_DATA', 'ROLE_ADMIN'], false),
            new Teammate($me->id()->value, Typed::object(Hydrator::stateOf($me)['personId'], ProfileId::class)->value, ['ROLE_USER', 'ROLE_PROSPECTOR'], false),
        ], $team->members);
    }

    public function testMyTeamTellsWhichMembersTurnedASecondFactorOn(): void
    {
        $account = $this->anAccount();
        $withTheApp = $this->aMemberOf($account, Role::User, Role::Prospector);
        $withoutTheApp = $this->aMemberOf($account, Role::User, Role::Prospector);
        $this->theAuthenticatorAppIsOnFor($withTheApp);
        self::service(Credentials::class)->register($withoutTheApp->id()->value, 'grace@exemple.fr', 'analytical-engine');

        $team = self::service(MyTeamRetriever::class)->of($withoutTheApp->id());

        $this->assertSame([[$withTheApp->id()->value, true], [$withoutTheApp->id()->value, false]], array_map(static fn (Teammate $teammate): array => [$teammate->memberId, $teammate->secondFactorIsOn], $team->members));
    }

    public function testAMemberWrittenBeforeTheTeamsIsInTheirTeamOnceTheKeysAreWrittenAgain(): void
    {
        $me = $this->aMemberOf($this->anAccount(), Role::User, Role::Prospector);
        $table = self::tableOf('accounts');
        $item = self::storedItem($table, AccountsKeys::member($me->id()->value), AccountsKeys::MEMBER);
        unset($item['GSI1PK'], $item['GSI1SK']);
        $table->batch([$item]);
        $this->assertSame([], self::service(MyTeamRetriever::class)->of($me->id())->members);

        self::service(DynamoMemberRepository::class)->writeTheKeysAgain();

        $this->assertSame([$me->id()->value], array_column(self::service(MyTeamRetriever::class)->of($me->id())->members, 'memberId'));
    }

    public function testARemovedMemberLeavesMyTeam(): void
    {
        $account = $this->anAccount();
        $me = $this->aMemberOf($account, Role::User, Role::Prospector);
        $removed = $this->removedFrom($account);

        $this->assertNotContains($removed->id()->value, array_column(self::service(MyTeamRetriever::class)->of($me->id())->members, 'memberId'));
    }

    public function testAMemberNeverRegisteredHasNoTeam(): void
    {
        $this->expectException(UnknownMember::class);

        self::service(MyTeamRetriever::class)->of(new MemberId(self::newIdentity()));
    }

    /**
     * @return iterable<string, array{list<Role>, bool}>
     */
    public static function rights(): iterable
    {
        yield 'a prospector' => [[Role::User, Role::Prospector], false];
        yield 'with the right to manage personal data' => [[Role::User, Role::Prospector, Role::PersonalData], true];
        yield 'an administrator' => [[Role::User, Role::Admin], true];
    }

    private function anAccount(): Account
    {
        $account = Account::open(new AccountId(self::newIdentity()), new LegalIdentity('SOLEAN IT'), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $account->relocateTo(new Address(city: 'Strasbourg'), null, Member::register(new MemberId(self::newIdentity()), $account->id(), new ProfileId(self::newIdentity()), Role::Admin), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(AccountRepository::class)->save($account);

        return $account;
    }

    private function aMemberOf(Account $account, Role ...$roles): Member
    {
        $member = Member::register(new MemberId(self::newIdentity()), $account->id(), new ProfileId(self::newIdentity()), ...$roles);
        self::service(MemberRepository::class)->save($member);

        return $member;
    }

    private function theAuthenticatorAppIsOnFor(Member $member): void
    {
        self::service(Credentials::class)->register($member->id()->value, 'ada@exemple.fr', 'analytical-engine');
        self::service(CognitoIdentityProviderClient::class)->adminSetUserMFAPreference([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'Username' => $member->id()->value,
            'SoftwareTokenMfaSettings' => ['Enabled' => true, 'PreferredMfa' => true],
        ]);
    }

    private function removedFrom(Account $account): Member
    {
        $administrator = $this->aMemberOf($account, ...Role::cases());
        $member = $this->aMemberOf($account, Role::User, Role::Prospector);
        $member->removeBy($administrator, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(MemberRepository::class)->save($member);

        return $member;
    }

    private function forgetThe(string $field, Member $member): void
    {
        $table = self::tableOf('accounts');
        $item = self::storedItem($table, AccountsKeys::member($member->id()->value), AccountsKeys::MEMBER);
        $document = Typed::document($item['member']);
        unset($document[$field]);
        $table->transact([$table->putting(['PK' => AccountsKeys::member($member->id()->value), 'SK' => AccountsKeys::MEMBER, 'member' => $document] + $item)]);
    }

    /**
     * Its item as written before an account could require a second factor.
     */
    private function writtenBeforeTheRequirement(Account $account): void
    {
        $table = self::tableOf('accounts');
        $item = self::storedItem($table, AccountsKeys::account($account->id()->value), AccountsKeys::ACCOUNT);
        $document = Typed::document($item['account']);
        unset($document['twoFactorRequired']);
        $table->batch([['account' => $document] + $item]);
    }
}
