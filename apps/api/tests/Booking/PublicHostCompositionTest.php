<?php

declare(strict_types=1);

namespace Tests\App\Booking;

use App\Booking\PublicHost;
use App\Booking\PublicHostComposition;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\MemberResponse;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersOutput;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\MemberPresentationResponse;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembers;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembersOutput;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembersService;

/**
 * Who a public booking link's host is, when Accounts or PersonalData no longer give their part.
 */
#[Group('unit')]
class PublicHostCompositionTest extends TestCase
{
    private const string HOST = 'a-host';
    private const string PERSON = 'a-person';

    public function testAHostWhomPersonalDataDoesNotPresentStillShowsTheirAccount(): void
    {
        $composition = new PublicHostComposition(self::accountsKnowing(self::member()), self::personalDataPresenting());

        $this->assertEquals(new PublicHost(null, null, null, 'SOLEAN IT', 'https://storage.test/solean.png', 'fr'), $composition->of(self::HOST));
    }

    public function testAHostWhomAccountsNoLongerKnowsShowsNobody(): void
    {
        $composition = new PublicHostComposition(self::accountsKnowing(), self::personalDataPresenting(new MemberPresentationResponse(self::PERSON, 'Camille', 'Martin', 'https://storage.test/camille.jpg')));

        $this->assertEquals(new PublicHost(null, null, null, null, null, 'fr'), $composition->of(self::HOST));
    }

    private static function member(): MemberResponse
    {
        return new MemberResponse(self::HOST, 'an-account', self::PERSON, true, false, null, 'SOLEAN IT', 'https://storage.test/solean.png', 'fr');
    }

    private static function accountsKnowing(MemberResponse ...$members): ViewMembersService
    {
        return new readonly class(array_column(array_map(static fn (MemberResponse $member): array => ['id' => $member->id, 'member' => $member], $members), 'member', 'id')) implements ViewMembersService {
            /**
             * @param array<string, MemberResponse> $members
             */
            public function __construct(private array $members)
            {
            }

            public function __invoke(ViewMembers $query, ViewMembersOutput $output): void
            {
                $output->present(array_intersect_key($this->members, array_flip($query->memberIds)));
            }
        };
    }

    private static function personalDataPresenting(MemberPresentationResponse ...$presentations): PresentMembersService
    {
        return new readonly class(array_values($presentations)) implements PresentMembersService {
            /**
             * @param list<MemberPresentationResponse> $presentations
             */
            public function __construct(private array $presentations)
            {
            }

            public function __invoke(PresentMembers $query, PresentMembersOutput $output): void
            {
                $output->present(array_values(array_filter($this->presentations, static fn (MemberPresentationResponse $presentation): bool => in_array($presentation->personId, $query->personIds, true))));
            }
        };
    }
}
