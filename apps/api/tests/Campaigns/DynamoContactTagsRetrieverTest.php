<?php

declare(strict_types=1);

namespace Tests\App\Campaigns;

use Prospecter\Core\Campaigns\Application\Port\ContactTagsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\FactRecorder;
use Prospecter\Core\Campaigns\Domain\Model\ContactFact;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

/**
 * What some contacts' tags derive from, read by their keys: here, the status Prospecting last told for each (ADR 0138).
 */
class DynamoContactTagsRetrieverTest extends ApiTestCase
{
    private AccountId $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
    }

    public function testEachContactComesWithTheStatusKeptForThem(): void
    {
        $ada = $this->kept();
        $grace = $this->kept();
        self::service(ProspectingStatusRepository::class)->keep($this->account, Holder::contact($ada), ProspectingStatus::Contacted);

        $this->assertSame([ProspectingStatus::Contacted->value, null], array_column(self::service(ContactTagsRetriever::class)->sourcesOf($this->account, [$ada, $grace]), 'status'));
    }

    public function testAStatusForgottenIsNoLongerRead(): void
    {
        $ada = $this->kept();
        self::service(ProspectingStatusRepository::class)->keep($this->account, Holder::contact($ada), ProspectingStatus::Contacted);

        self::service(ProspectingStatusRepository::class)->forget($this->account, Holder::contact($ada));

        $this->assertSame([null], array_column(self::service(ContactTagsRetriever::class)->sourcesOf($this->account, [$ada]), 'status'));
    }

    private function kept(): ContactId
    {
        $contact = new ContactId(self::newIdentity());
        self::service(FactRecorder::class)->record(new ContactFact($this->account, $contact, 1, true, Reach::none()));

        return $contact;
    }
}
