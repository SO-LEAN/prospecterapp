<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Booking\Domain\Model\HostIdentity;
use Prospecter\Core\Booking\Domain\Model\HostMembership;
use Prospecter\Core\Booking\Domain\Model\HostPresentation;
use Prospecter\Core\Booking\Domain\Port\HostPresentations;
use Prospecter\Core\Booking\Domain\Port\Hosts;
use Prospecter\Core\Booking\Domain\Service\HostIdentities;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * How a host presents themselves. The scenarios cover a host whom PersonalData presents. No scenario reaches a host
 * whom PersonalData does not present yet.
 */
final class HostIdentitiesTest extends TestCase
{
    private const string HOST = '0190a1c0-0000-7000-8000-000000000001';

    public function testAHostWhomPersonalDataDoesNotPresentStillShowsTheirAccount(): void
    {
        $identities = new HostIdentities(self::hostsKnowing(new HostMembership('a-person', 'SOLEAN IT', 'https://storage.test/solean.png')), self::presentationsKnowingNobody());

        $this->assertEquals(new HostIdentity(null, null, null, 'SOLEAN IT', 'https://storage.test/solean.png'), $identities->identityOf(new MemberId(self::HOST)));
    }

    private static function hostsKnowing(HostMembership $membership): Hosts
    {
        return new readonly class($membership) implements Hosts {
            public function __construct(private HostMembership $membership)
            {
            }

            public function accountOf(MemberId $host): AccountId
            {
                return new AccountId('0190a1c0-0000-7000-8000-0000000000aa');
            }

            public function membershipOf(MemberId $host): HostMembership
            {
                return $this->membership;
            }

            public function readsPersonalData(MemberId $host): bool
            {
                return true;
            }
        };
    }

    private static function presentationsKnowingNobody(): HostPresentations
    {
        return new readonly class implements HostPresentations {
            public function presentationOf(string $personId): ?HostPresentation
            {
                return null;
            }
        };
    }
}
