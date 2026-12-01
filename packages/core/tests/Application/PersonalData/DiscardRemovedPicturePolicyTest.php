<?php

declare(strict_types=1);

namespace Tests\Core\Application\PersonalData;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Application\Person\DiscardRemovedPicture\DiscardRemovedPicture;
use Prospecter\Core\PersonalData\Application\Policy\DiscardRemovedPicturePolicy;
use Prospecter\Core\PersonalData\Domain\Event\PersonPictureRemoved;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

class DiscardRemovedPicturePolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string PERSON = '01960000-0000-7000-8000-000000000003';
    private const string PICTURE = 'https://storage.test/nicolas.jpg';
    private const string AT = '2026-12-01 09:00 UTC';

    public function testARemovedPicturesFileLeavesTheStorage(): void
    {
        $removed = new PersonPictureRemoved(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new PersonId(self::PERSON), self::PICTURE, new \DateTimeImmutable(self::AT));

        $this->assertEquals(new DiscardRemovedPicture(self::PICTURE, new \DateTimeImmutable(self::AT)), new DiscardRemovedPicturePolicy()($removed));
    }
}
