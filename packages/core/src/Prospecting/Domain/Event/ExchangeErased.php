<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ExchangeErased extends ExchangeEvent
{
    /**
     * @param list<string>         $files
     * @param list<OrganizationId> $keptFor
     */
    public function __construct(
        AccountId $accountId,
        MemberId $by,
        ExchangeId $exchange,
        public array $files,
        \DateTimeImmutable $occurredAt,
        public ?ContactId $contact = null,
        public ?CampaignId $campaign = null,
        public bool $withItsOrganization = false,
        public array $keptFor = [],
    ) {
        parent::__construct($accountId, $by, $exchange, $occurredAt);
    }
}
