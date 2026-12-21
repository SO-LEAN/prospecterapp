<?php

declare(strict_types=1);

namespace Tests\App\PersonalData;

use Prospecter\Core\PersonalData\Application\Contact\PersonPurpose;
use Prospecter\Core\PersonalData\Application\Port\PersonPurposeRetriever;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever reads each person's account and purpose from the repository's items, without restoring the person
 * (ADR 0088).
 */
class DynamoPersonPurposeRetrieverTest extends ApiTestCase
{
    public function testThePersonsAskedComeWithTheirAccountAndTheirPurpose(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aPerson($account, Purpose::Prospecting);
        $grace = $this->aPerson($account, Purpose::Membership);

        $purposes = self::service(PersonPurposeRetriever::class)->ofIds([$ada, $grace, new PersonId(self::newIdentity())]);

        $this->assertEqualsCanonicalizing([
            new PersonPurpose($ada->value, $account->value, 'prospecting'),
            new PersonPurpose($grace->value, $account->value, 'membership'),
        ], $purposes->persons);
    }

    private function aPerson(AccountId $account, Purpose $purpose): PersonId
    {
        $person = Person::collect(new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new PersonId(self::newIdentity()), $purpose, new ContactCard(new PersonName('Ada', 'Lovelace')));
        self::service(PersonRepository::class)->save($person);

        return $person->id();
    }
}
