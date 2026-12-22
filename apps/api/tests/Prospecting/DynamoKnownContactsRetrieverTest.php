<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Port\KnownContactsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever names the contacts every account knows from the links to their organizations and from the contacts
 * to attach, without restoring them (ADR 0088).
 */
class DynamoKnownContactsRetrieverTest extends ApiTestCase
{
    public function testItNamesTheContactsOfTheOrganizationsAndTheContactsToAttach(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $member = new MemberId(self::newIdentity());
        $at = new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS);
        $attached = new ContactId(self::newIdentity());
        $toAttach = new ContactId(self::newIdentity());
        $organization = Organization::prospectedBy(new Gesture($accountId, $member, $at), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('ACME', 'SAS'), new ContactDetails()));
        $organization->addContact($attached, $member, $at);
        self::service(OrganizationRepository::class)->save($organization);
        self::service(ContactToAttachRepository::class)->save(ContactToAttach::metBy(new Prospector($member, $accountId), $toAttach, $at, $at));

        $named = [];
        foreach (self::service(KnownContactsRetriever::class)->all() as $contact => $account) {
            $named[$contact] = $account;
        }

        $this->assertSame([$accountId->value, $accountId->value], [$named[$attached->value] ?? null, $named[$toAttach->value] ?? null]);
    }
}
