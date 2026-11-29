<?php

declare(strict_types=1);

namespace Tests\App\Campaigns;

use Prospecter\Core\Campaigns\Domain\Model\OrganizationId as CampaignsOrganizationId;
use Prospecter\Core\Campaigns\Domain\Port\TaggableOrganizations;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/** Campaigns tags the organizations that Prospecting says an account prospects (ADR 0045, 0089). */
class ProspectingTaggableOrganizationsTest extends ApiTestCase
{
    public function testOnlyTheOrganizationsTheAccountProspectsAreTaggable(): void
    {
        $account = new AccountId(self::newIdentity());
        $acme = $this->prospectedBy($account);
        $globex = $this->prospectedBy($account);
        $initech = $this->prospectedBy(new AccountId(self::newIdentity()));
        $unknown = new CampaignsOrganizationId(self::newIdentity());

        $taggable = self::service(TaggableOrganizations::class)->prospectedAmong([$acme, $initech, $unknown, $globex], $account);

        $this->assertEquals([$acme, $globex], $taggable);
    }

    private function prospectedBy(AccountId $account): CampaignsOrganizationId
    {
        $gesture = new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organization = Organization::prospectedBy($gesture, new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('ACME'), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return new CampaignsOrganizationId($organization->id()->value);
    }
}
