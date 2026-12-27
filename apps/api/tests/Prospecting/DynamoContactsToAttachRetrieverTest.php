<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Contact\ContactWaitingToAttach;
use Prospecter\Core\Prospecting\Application\Port\ContactsToAttachRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The holders of the contacts to attach, read by their persons in the items `DynamoContactToAttachRepository` writes.
 */
class DynamoContactsToAttachRetrieverTest extends ApiTestCase
{
    public function testItReadsTheHolderOfEachContactToAttachOfTheAccount(): void
    {
        $held = $this->aContactToAttachHeldBy('prospector-user');
        $unknown = self::newIdentity();

        $holders = self::service(ContactsToAttachRetriever::class)->holdersOf([new ContactId($held), new ContactId($unknown)], $this->accountOfTheFixtures());

        $this->assertEquals([$held => new MemberId($this->memberIdOf('prospector-user'))], $holders->holders);
    }

    public function testAnotherAccountReadsNoHolder(): void
    {
        $held = $this->aContactToAttachHeldBy('prospector-user');

        $this->assertSame([], self::service(ContactsToAttachRetriever::class)->holdersOf([new ContactId($held)], new AccountId(self::newIdentity()))->holders);
    }

    public function testItReadsWhoHoldsAContactToAttachAndWhenTheAccountRecordedThem(): void
    {
        $held = $this->aContactToAttachHeldBy('prospector-user');

        $waiting = self::service(ContactsToAttachRetriever::class)->findWaiting(new ContactId($held), $this->accountOfTheFixtures());

        $this->assertEquals(new ContactWaitingToAttach($this->memberIdOf('prospector-user'), new \DateTimeImmutable('2026-10-10 10:00 Europe/Paris')), $waiting);
    }

    public function testAnotherAccountFindsNoContactWaitingToAttach(): void
    {
        $held = $this->aContactToAttachHeldBy('prospector-user');

        $this->assertNull(self::service(ContactsToAttachRetriever::class)->findWaiting(new ContactId($held), new AccountId(self::newIdentity())));
    }

    private function aContactToAttachHeldBy(string $member): string
    {
        $person = self::newIdentity();
        $at = new \DateTimeImmutable('2026-10-10 10:00 Europe/Paris');
        $holder = new Prospector(new MemberId($this->memberIdOf($member)), new AccountId($this->accountOfTheFixtures()->value), managesPersonalData: true);
        self::service(ContactToAttachRepository::class)->save(ContactToAttach::metBy($holder, new ContactId($person), $at->modify('+3 days'), $at));

        return $person;
    }
}
