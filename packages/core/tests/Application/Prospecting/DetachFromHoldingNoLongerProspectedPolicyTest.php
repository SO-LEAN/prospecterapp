<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Organization\DetachFromHoldingNoLongerProspected\DetachFromHoldingNoLongerProspected;
use Prospecter\Core\Prospecting\Application\Policy\DetachFromHoldingNoLongerProspectedPolicy;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryOrganizationRepository;
use Tests\Core\Double\InMemorySubsidiaryIdsRetriever;

class DetachFromHoldingNoLongerProspectedPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string GROUPE_ACME = '01960000-0000-7000-8000-000000000003';
    private const string ACME = '01960000-0000-7000-8000-000000000004';
    private const string ACME_ALSACE = '01960000-0000-7000-8000-000000000005';
    private const string INITECH = '01960000-0000-7000-8000-000000000006';
    private const string INITRODE = '01960000-0000-7000-8000-000000000007';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testEachSubsidiaryLeavesTheHoldingNoLongerProspectedByItsOwnCommand(): void
    {
        $holding = $this->prospect(self::GROUPE_ACME);
        $anotherHolding = $this->prospect(self::INITECH);
        $this->prospect(self::ACME, attachedTo: $holding);
        $this->prospect(self::ACME_ALSACE, attachedTo: $holding);
        $this->prospect(self::INITRODE, attachedTo: $anotherHolding);

        $this->assertEquals([
            self::ACME => $this->detaching(self::ACME),
            self::ACME_ALSACE => $this->detaching(self::ACME_ALSACE),
        ], $this->policy()($this->prospectingStopped()));
    }

    public function testAHoldingWithoutSubsidiarySendsNothing(): void
    {
        $this->prospect(self::GROUPE_ACME);

        $this->assertSame([], $this->policy()($this->prospectingStopped()));
    }

    private function policy(): DetachFromHoldingNoLongerProspectedPolicy
    {
        return new DetachFromHoldingNoLongerProspectedPolicy(new InMemorySubsidiaryIdsRetriever($this->database));
    }

    private function prospectingStopped(): ProspectingStopped
    {
        return new ProspectingStopped(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OrganizationId(self::GROUPE_ACME), new \DateTimeImmutable(self::AT));
    }

    private function detaching(string $subsidiary): DetachFromHoldingNoLongerProspected
    {
        return new DetachFromHoldingNoLongerProspected(
            memberId: self::MEMBER,
            holdingId: self::GROUPE_ACME,
            organizationId: $subsidiary,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }

    private function prospect(string $id, ?Organization $attachedTo = null): Organization
    {
        $at = new \DateTimeImmutable(self::AT);
        $organization = Organization::prospectedBy(new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), $at), new OrganizationId($id), new StartingPoint(new LegalIdentity($id), new ContactDetails()));

        if (null !== $attachedTo) {
            $organization->attachToHolding($attachedTo, by: new MemberId(self::MEMBER), at: $at);
        }

        new InMemoryOrganizationRepository($this->database)->save($organization);

        return $organization;
    }
}
