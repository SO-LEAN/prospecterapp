<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Port\SubsidiaryIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * A holding's subsidiaries, read from the index the repository writes, without restoring them (ADR 0088).
 */
class DynamoSubsidiaryIdsRetrieverTest extends ApiTestCase
{
    private Prospector $prospector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
    }

    public function testTheSubsidiariesOfAHoldingAreThoseAttachedToIt(): void
    {
        $holding = $this->saved($this->prospected('Groupe ACME'));
        $anotherHolding = $this->saved($this->prospected('Initech'));
        $acme = $this->saved($this->attachedTo($holding, $this->prospected('ACME')));
        $alsace = $this->saved($this->attachedTo($holding, $this->prospected('ACME Alsace')));
        $this->saved($this->attachedTo($anotherHolding, $this->prospected('Initrode')));
        $this->saved($this->prospected('Globex'));

        $ids = self::service(SubsidiaryIdsRetriever::class)->of($holding->id());

        $this->assertEqualsCanonicalizing([$acme->id()->value, $alsace->id()->value], $ids);
    }

    public function testAHoldingWithoutSubsidiaryHasNone(): void
    {
        $holding = $this->saved($this->prospected('Groupe ACME'));

        $this->assertSame([], self::service(SubsidiaryIdsRetriever::class)->of($holding->id()));
    }

    private function prospected(string $corporateName): Organization
    {
        return Organization::prospectedBy($this->gesture(), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($corporateName), new ContactDetails()));
    }

    private function attachedTo(Organization $holding, Organization $subsidiary): Organization
    {
        $subsidiary->attachToHolding($holding, by: $this->prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));

        return $subsidiary;
    }

    private function gesture(): Gesture
    {
        return new Gesture($this->prospector->accountId, $this->prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
    }

    private function saved(Organization $organization): Organization
    {
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }
}
