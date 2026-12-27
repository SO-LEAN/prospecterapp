<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use App\Accounts\Persistence\AccountsKeys;
use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

/**
 * The sign-ups in the Accounts table, under `SIGN_UP#<id>` / `SIGN_UP`, restored as they were saved.
 */
class DynamoSignUpRepositoryTest extends ApiTestCase
{
    private const string CONFIRMED_AT = '2026-12-09T10:00:00+00:00';

    public function testASignUpIsRestoredAsItWasSaved(): void
    {
        $id = new SignUpId(self::newIdentity());
        $accountId = new AccountId(self::newIdentity());
        $this->repository()->save(SignUp::start($id, $accountId, new LegalIdentity('Atelier Martin', 'SARL'), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)));
        $signUp = $this->repository()->get($id);
        $signUp->confirm(new \DateTimeImmutable(self::CONFIRMED_AT));
        $this->repository()->save($signUp);

        $this->assertEquals([
            'id' => $id,
            'accountId' => $accountId,
            'legalIdentity' => new LegalIdentity('Atelier Martin', 'SARL'),
            'status' => SignUpStatus::AwaitingValidation,
            'createdAt' => new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS),
            'modifiedAt' => new \DateTimeImmutable(self::CONFIRMED_AT),
            'attempts' => 1,
        ], array_diff_key(Hydrator::stateOf($this->repository()->get($id)), ['recordedEvents' => true]));
    }

    public function testASignUpSignedUpAgainKeepsItsAttempts(): void
    {
        $id = new SignUpId(self::newIdentity());
        $signUp = SignUp::start($id, new AccountId(self::newIdentity()), new LegalIdentity('Atelier Martin'), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $signUp->confirm(new \DateTimeImmutable(self::CONFIRMED_AT));
        $signUp->refuse(new \DateTimeImmutable(self::CONFIRMED_AT));
        $signUp->signUpAgain(new LegalIdentity('Atelier Martin & fils', 'SARL'), new \DateTimeImmutable(self::CONFIRMED_AT));
        $this->repository()->save($signUp);

        $this->assertEquals([2, SignUpStatus::AwaitingConfirmation, new LegalIdentity('Atelier Martin & fils', 'SARL')], self::attemptsStatusAndIdentityOf($this->repository()->get($id)));
    }

    public function testASignUpWrittenBeforeItsAttemptsWereKeptHasOne(): void
    {
        $id = new SignUpId(self::newIdentity());
        $this->repository()->save(SignUp::start($id, new AccountId(self::newIdentity()), new LegalIdentity('Atelier Martin'), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)));
        $table = self::tableOf('accounts');
        $item = self::storedItem($table, AccountsKeys::signUp($id->value), AccountsKeys::SIGN_UP);
        $item['signUp'] = array_diff_key(Typed::document($item['signUp']), ['attempts' => true]);
        $table->batch([$item]);

        $this->assertSame(1, Hydrator::stateOf($this->repository()->get($id))['attempts']);
    }

    /**
     * @return array{mixed, mixed, mixed}
     */
    private static function attemptsStatusAndIdentityOf(SignUp $signUp): array
    {
        $state = Hydrator::stateOf($signUp);

        return [$state['attempts'], $state['status'], $state['legalIdentity']];
    }

    public function testASignUpNeverSavedIsUnknown(): void
    {
        $id = new SignUpId(self::newIdentity());

        $this->expectException(UnknownSignUp::class);
        $this->expectExceptionMessageIs(sprintf('Sign-up %s not found', $id));

        $this->repository()->get($id);
    }

    private function repository(): SignUpRepository
    {
        return self::service(SignUpRepository::class);
    }
}
