<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Contact\DetachForgottenContact\DetachForgottenContact;
use Prospecter\Core\Prospecting\Application\Policy\DetachForgottenContactPolicy;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryOrganizationOfContactRetriever;
use Tests\Core\Double\InMemoryOrganizationRepository;

class DetachForgottenContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string ACME = '01960000-0000-7000-8000-000000000004';
    private const string GROUPE_ACME = '01960000-0000-7000-8000-000000000005';
    private const string INITECH = '01960000-0000-7000-8000-000000000006';
    private const string ANOTHER_ACCOUNT = '01960000-0000-7000-8000-000000000007';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testAForgottenContactLeavesEachOrganizationNamingItByItsOwnCommand(): void
    {
        $this->prospect(self::ACME, naming: self::CONTACT);
        $this->prospect(self::GROUPE_ACME, naming: self::CONTACT);
        $this->prospect(self::INITECH);

        $this->assertEquals([
            self::ACME => $this->detachingFrom(self::ACME),
            self::GROUPE_ACME => $this->detachingFrom(self::GROUPE_ACME),
        ], $this->policy()($this->contactForgotten()));
    }

    public function testAnotherAccountsOrganizationIsLeftAlone(): void
    {
        $this->prospect(self::ACME, naming: self::CONTACT, by: self::ANOTHER_ACCOUNT);

        $this->assertSame([], $this->policy()($this->contactForgotten()));
    }

    private function policy(): DetachForgottenContactPolicy
    {
        return new DetachForgottenContactPolicy(new InMemoryOrganizationOfContactRetriever($this->database));
    }

    private function contactForgotten(): ContactForgotten
    {
        return new ContactForgotten(self::ACCOUNT, self::MEMBER, self::CONTACT, new \DateTimeImmutable(self::AT));
    }

    private function detachingFrom(string $organization): DetachForgottenContact
    {
        return new DetachForgottenContact(
            accountId: self::ACCOUNT,
            memberId: self::MEMBER,
            organizationId: $organization,
            contactId: self::CONTACT,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }

    private function prospect(string $id, ?string $naming = null, string $by = self::ACCOUNT): void
    {
        $at = new \DateTimeImmutable(self::AT);
        $organization = Organization::prospectedBy(new Gesture(new AccountId($by), new MemberId(self::MEMBER), $at), new OrganizationId($id), new StartingPoint(new LegalIdentity($id), new ContactDetails()));

        if (null !== $naming) {
            $organization->addContact(new ContactId($naming), new MemberId(self::MEMBER), $at);
        }

        new InMemoryOrganizationRepository($this->database)->save($organization);
    }
}
