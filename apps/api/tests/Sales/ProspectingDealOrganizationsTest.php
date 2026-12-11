<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Sales\Domain\Model\OrganizationId as SalesOrganizationId;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/** Sales names its opportunities' organizations as Prospecting names those the account prospects (ADR 0263). */
class ProspectingDealOrganizationsTest extends ApiTestCase
{
    public function testTheOrganizationsTheAccountProspectsAreNamedByTheirIds(): void
    {
        $account = new AccountId(self::newIdentity());
        $safran = $this->prospectedBy($account, 'Safran SA');
        $alten = $this->prospectedBy($account, 'Alten');
        $elsewhere = $this->prospectedBy(new AccountId(self::newIdentity()), 'Kiabi SAS');

        $names = self::service(DealOrganizations::class)->namesAmong($account, [$safran, $elsewhere, $alten]);
        $expected = [$safran->value => 'Safran SA', $alten->value => 'Alten'];
        ksort($names);
        ksort($expected);

        $this->assertSame($expected, $names);
    }

    private function prospectedBy(AccountId $account, string $name): SalesOrganizationId
    {
        $gesture = new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organization = Organization::prospectedBy($gesture, new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($name), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return new SalesOrganizationId($organization->id()->value);
    }
}
