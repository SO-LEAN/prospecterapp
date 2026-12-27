<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use App\Accounts\Persistence\AccountsKeys;
use App\Accounts\Persistence\DynamoSignUpRepository;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Port\ListedSignUpRetriever;
use Prospecter\Core\Accounts\Application\Port\MySignUpRetriever;
use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

/**
 * The sign-ups as their person and the super administrator read them, from the items `DynamoSignUpRepository`
 * writes, without restoring them (ADR 0088).
 */
class DynamoSignUpRetrieversTest extends ApiTestCase
{
    private const string CONFIRMED_AT = '2026-12-09T10:00:00+00:00';

    public function testMySignUpGivesMyOrganizationSIdentityAndWhereItStands(): void
    {
        $signUp = $this->aSignUpOf('Atelier Martin', 'SARL');

        $mine = self::service(MySignUpRetriever::class)->of($signUp->id());

        $this->assertSame([$signUp->id()->value, 'Atelier Martin', 'SARL', 'awaitingConfirmation'], [$mine->id, $mine->organizationCorporateName, $mine->organizationForm, $mine->status]);
    }

    public function testASignUpNeverSavedIsUnknownToItsPerson(): void
    {
        $id = new SignUpId(self::newIdentity());

        $this->expectException(UnknownSignUp::class);
        $this->expectExceptionMessageIs(sprintf('Sign-up %s not found', $id));

        self::service(MySignUpRetriever::class)->of($id);
    }

    public function testTheSignUpsToValidateComeBySliceTheOldestFirst(): void
    {
        $beforeThem = self::newIdentity();
        $martin = $this->aConfirmedSignUpOf('Atelier Martin');
        $this->aSignUpOf('Garage Dupont');
        $durand = $this->aConfirmedSignUpOf('Boulangerie Durand');
        $leroy = $this->aConfirmedSignUpOf('Menuiserie Leroy');

        $first = $this->listed()->sliceIn(SignUpList::ToValidate, $beforeThem, 2);
        $next = $this->listed()->sliceIn(SignUpList::ToValidate, $first->next, 2);

        $this->assertSame([$martin->id()->value, $durand->id()->value], self::idsOf($first->signUps));
        $this->assertSame([$leroy->id()->value], self::idsOf($next->signUps));
        $this->assertNull($next->next);
    }

    public function testARefusedSignUpLeavesTheSignUpsToValidateForTheRefusedOnes(): void
    {
        $beforeIt = self::newIdentity();
        $signUp = $this->aConfirmedSignUpOf('Atelier Martin');
        $signUp->refuse(new \DateTimeImmutable(self::CONFIRMED_AT));
        self::service(SignUpRepository::class)->save($signUp);

        $this->assertSame([], self::idsOf($this->listed()->sliceIn(SignUpList::ToValidate, $beforeIt, 10)->signUps));
        $this->assertSame([$signUp->id()->value], self::idsOf($this->listed()->sliceIn(SignUpList::Refused, $beforeIt, 10)->signUps));
    }

    public function testASignUpWrittenBeforeTheListsIsListedOnceItsKeysAreWrittenAgain(): void
    {
        $beforeIt = self::newIdentity();
        $signUp = $this->aConfirmedSignUpOf('Atelier Martin');
        $table = self::tableOf('accounts');
        $item = self::storedItem($table, AccountsKeys::signUp($signUp->id()->value), AccountsKeys::SIGN_UP);
        unset($item['GSI1PK'], $item['GSI1SK']);
        $table->batch([$item]);
        $this->assertSame([], self::idsOf($this->listed()->sliceIn(SignUpList::ToValidate, $beforeIt, 10)->signUps));

        self::service(DynamoSignUpRepository::class)->writeTheKeysAgain();

        $this->assertSame([$signUp->id()->value], self::idsOf($this->listed()->sliceIn(SignUpList::ToValidate, $beforeIt, 10)->signUps));
    }

    public function testTheSuperAdministratorCountsTheSignUpsAwaitingValidationAloneNeitherUnconfirmedNorFrozen(): void
    {
        $this->aConfirmedSignUpOf('Atelier Martin');
        $this->aConfirmedSignUpOf('Boulangerie Durand');
        $this->aSignUpOf('Garage Dupont');
        $frozen = $this->aConfirmedSignUpOf('Menuiserie Leroy');
        $frozen->freeze(new \DateTimeImmutable(self::CONFIRMED_AT));
        self::service(SignUpRepository::class)->save($frozen);

        $this->assertSame(2, $this->listed()->countWith(SignUpStatus::AwaitingValidation));
    }

    public function testASignUpWrittenBeforeItsStatusWasIndexedIsCountedOnceItsKeysAreWrittenAgain(): void
    {
        $signUp = $this->aConfirmedSignUpOf('Atelier Martin');
        $table = self::tableOf('accounts');
        $item = self::storedItem($table, AccountsKeys::signUp($signUp->id()->value), AccountsKeys::SIGN_UP);
        unset($item['GSI2PK'], $item['GSI2SK']);
        $table->batch([$item]);
        $this->assertSame(0, $this->listed()->countWith(SignUpStatus::AwaitingValidation));

        self::service(DynamoSignUpRepository::class)->writeTheKeysAgain();

        $this->assertSame(1, $this->listed()->countWith(SignUpStatus::AwaitingValidation));
    }

    public function testAListedSignUpTellsWhereItStandsAndWhatTheSuperAdministratorMayDecide(): void
    {
        $signUp = $this->aConfirmedSignUpOf('Atelier Martin', 'SARL');

        $this->assertEquals(new ListedSignUp(
            $signUp->id()->value,
            'Atelier Martin',
            'SARL',
            'awaitingValidation',
            1,
            ['Accept', 'Attach', 'Refuse', 'Freeze'],
            new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS),
            new \DateTimeImmutable(self::CONFIRMED_AT),
        ), $this->listed()->of($signUp->id()));
    }

    public function testASignUpWrittenBeforeItsAttemptsWereKeptIsListedWithOne(): void
    {
        $signUp = $this->aConfirmedSignUpOf('Atelier Martin');
        $table = self::tableOf('accounts');
        $item = self::storedItem($table, AccountsKeys::signUp($signUp->id()->value), AccountsKeys::SIGN_UP);
        $item['signUp'] = array_diff_key(Typed::document($item['signUp']), ['attempts' => true]);
        $table->batch([$item]);

        $this->assertSame(1, $this->listed()->of($signUp->id())->attempts);
    }

    public function testASignUpNeverSavedIsUnknownToTheSuperAdministrator(): void
    {
        $id = new SignUpId(self::newIdentity());

        $this->expectException(UnknownSignUp::class);
        $this->expectExceptionMessageIs(sprintf('Sign-up %s not found', $id));

        $this->listed()->of($id);
    }

    private function aConfirmedSignUpOf(string $corporateName, ?string $form = null): SignUp
    {
        $signUp = $this->aSignUpOf($corporateName, $form);
        $signUp->confirm(new \DateTimeImmutable(self::CONFIRMED_AT));
        self::service(SignUpRepository::class)->save($signUp);

        return $signUp;
    }

    /**
     * @param list<ListedSignUp> $signUps
     *
     * @return list<string>
     */
    private static function idsOf(array $signUps): array
    {
        return array_map(static fn (ListedSignUp $signUp): string => $signUp->id, $signUps);
    }

    private function listed(): ListedSignUpRetriever
    {
        return self::service(ListedSignUpRetriever::class);
    }

    private function aSignUpOf(string $corporateName, ?string $form = null): SignUp
    {
        $signUp = SignUp::start(new SignUpId(self::newIdentity()), new AccountId(self::newIdentity()), new LegalIdentity($corporateName, $form), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(SignUpRepository::class)->save($signUp);

        return $signUp;
    }
}
