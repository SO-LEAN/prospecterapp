<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Port\DesignatedOrganizationRetriever;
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
 * The retriever finds the organizations by their emails' reservations in the account, without reading the
 * organizations (ADR 0088).
 */
class DynamoDesignatedOrganizationRetrieverTest extends ApiTestCase
{
    public function testTheOrganizationsHavingEmailsAreFoundByTheirReservations(): void
    {
        $account = new AccountId(self::newIdentity());
        $acme = $this->organizationWithTheEmail($account, 'contact@acme.test');
        $this->organizationWithTheEmail(new AccountId(self::newIdentity()), 'contact@globex.test');

        $found = self::service(DesignatedOrganizationRetriever::class)->withEmails($account, [new Email('contact@acme.test'), new Email('contact@globex.test'), new Email('nobody@acme.test')]);

        $this->assertEquals(['contact@acme.test' => $acme], $found);
    }

    private function organizationWithTheEmail(AccountId $account, string $email): OrganizationId
    {
        $organization = Organization::prospectedBy(new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity(), new ContactDetails(new Email($email))));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization->id();
    }
}
