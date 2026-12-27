<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Organization\OrganizationAccount;
use Prospecter\Core\Prospecting\Application\Port\OrganizationAccountRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever reads each organization's account and email from the repository's items, without restoring the
 * organization (ADR 0088).
 */
class DynamoOrganizationAccountRetrieverTest extends ApiTestCase
{
    public function testAnOrganizationComesWithItsAccountAndItsEmail(): void
    {
        $account = new AccountId(self::newIdentity());
        $acme = $this->anOrganization($account, new ContactDetails(new Email('contact@acme.test')));

        $read = self::service(OrganizationAccountRetriever::class)->ofIds([$acme]);

        $this->assertEquals([new OrganizationAccount($acme->value, $account->value, 'contact@acme.test')], $read->organizations);
    }

    public function testAnotherAccountsOrganizationComesWithItsOwnAccount(): void
    {
        $account = new AccountId(self::newIdentity());
        $other = new AccountId(self::newIdentity());
        $acme = $this->anOrganization($account, new ContactDetails(new Email('contact@acme.test')));
        $globex = $this->anOrganization($other, new ContactDetails(new Email('contact@globex.test')));

        $read = self::service(OrganizationAccountRetriever::class)->ofIds([$acme, $globex]);

        $this->assertEqualsCanonicalizing([
            new OrganizationAccount($acme->value, $account->value, 'contact@acme.test'),
            new OrganizationAccount($globex->value, $other->value, 'contact@globex.test'),
        ], $read->organizations);
    }

    public function testAnOrganizationWithoutAnEmailHasNone(): void
    {
        $account = new AccountId(self::newIdentity());
        $initech = $this->anOrganization($account, new ContactDetails());

        $read = self::service(OrganizationAccountRetriever::class)->ofIds([$initech]);

        $this->assertEquals([new OrganizationAccount($initech->value, $account->value, null)], $read->organizations);
    }

    public function testAnUnknownOrganizationIsAbsent(): void
    {
        $read = self::service(OrganizationAccountRetriever::class)->ofIds([new OrganizationId(self::newIdentity())]);

        $this->assertSame([], $read->organizations);
    }

    private function anOrganization(AccountId $account, ContactDetails $contactDetails): OrganizationId
    {
        $organization = Organization::prospectedBy(new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('Initech'), $contactDetails));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization->id();
    }
}
