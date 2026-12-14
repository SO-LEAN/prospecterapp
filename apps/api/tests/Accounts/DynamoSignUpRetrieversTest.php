<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use Prospecter\Core\Accounts\Application\Port\MySignUpRetriever;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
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

    private function aSignUpOf(string $corporateName, ?string $form = null): SignUp
    {
        $signUp = SignUp::start(new SignUpId(self::newIdentity()), new AccountId(self::newIdentity()), new LegalIdentity($corporateName, $form), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(SignUpRepository::class)->save($signUp);

        return $signUp;
    }
}
