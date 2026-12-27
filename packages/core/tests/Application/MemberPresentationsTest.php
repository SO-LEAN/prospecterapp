<?php

declare(strict_types=1);

namespace Tests\Core\Application;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Application\Profile\MemberPresentation;
use Prospecter\Core\PersonalData\Application\Profile\MemberPresentations;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\MemberPresentationResponse;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;
use Prospecter\Core\SharedKernel\Domain\File\File;

final class MemberPresentationsTest extends TestCase
{
    private const string ADA = '0190a1c0-0000-7000-8000-0000000000ad';
    private const string GRACE = '0190a1c0-0000-7000-8000-0000000000ae';

    public function testTheMembersPresentedAfterAProspectedPersonComeAsAList(): void
    {
        $presented = new MemberPresentations([
            new MemberPresentation(self::ADA, 'Ada', 'Lovelace', null, 'prospecting'),
            new MemberPresentation(self::GRACE, 'Grace', 'Hopper', FileResponse::orNone(new File('https://storage.test/grace.jpg', 'jpg', 4096)), 'membership'),
        ])->presented();

        $this->assertSame([self::GRACE], array_map(static fn (MemberPresentationResponse $member): string => $member->personId, $presented));
    }

    public function testAMemberWithoutAPictureIsPresentedWithoutOne(): void
    {
        $presented = new MemberPresentations([new MemberPresentation(self::GRACE, 'Grace', 'Hopper', null, 'membership')])->presented();

        $this->assertSame([null], array_map(static fn (MemberPresentationResponse $member): ?string => $member->pictureUrl, $presented));
    }
}
