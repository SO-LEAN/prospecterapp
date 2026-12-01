<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Domain\Event\PersonPictureRemoved;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\NewContact;
use Prospecter\Core\PersonalData\Domain\Model\OrganizationId;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A contact's picture is personal data: it goes with the contact. Its file in the storage is discarded once the
 * contact is forgotten.
 */
class PersonPictureTest extends TestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string CONTACT = '0190a1c0-0000-7000-8000-000000000003';
    private const string MANAGER = '0190a1c0-0000-7000-8000-000000000004';
    private const string ORGANIZATION = '0190a1c0-0000-7000-8000-000000000005';
    private const string PICTURE = 'https://storage.test/nicolas.jpg';

    public function testForgettingAContactRemovesTheirPicture(): void
    {
        $contact = $this->aContact();
        $contact->changePicture(new File(self::PICTURE, 'jpg', 4096), self::manager(), new \DateTimeImmutable(self::AT));
        $contact->releaseEvents();

        $contact->forget(self::manager(), new \DateTimeImmutable(self::AT));

        $this->assertContainsEquals(new PersonPictureRemoved(new AccountId(self::ACCOUNT), new MemberId(self::MANAGER), new PersonId(self::CONTACT), self::PICTURE, new \DateTimeImmutable(self::AT)), $contact->releaseEvents());
    }

    public function testForgettingAContactWithoutAPictureRemovesNone(): void
    {
        $contact = $this->aContact();
        $contact->releaseEvents();

        $contact->forget(self::manager(), new \DateTimeImmutable(self::AT));

        $this->assertSame([], array_filter($contact->releaseEvents(), static fn (object $event): bool => $event instanceof PersonPictureRemoved));
    }

    private function aContact(): Person
    {
        return Person::collectAsContact(self::manager(), new NewContact(new PersonId(self::CONTACT), new ContactCard(), [new OrganizationId(self::ORGANIZATION)]), new \DateTimeImmutable(self::AT));
    }

    private static function manager(): Reader
    {
        return new Reader(new MemberId(self::MANAGER), new AccountId(self::ACCOUNT), new PersonId(self::MANAGER), true);
    }
}
