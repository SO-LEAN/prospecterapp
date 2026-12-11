<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A prospector erased an exchange from every timeline. Its attached files remain to be removed from the private
 * storage. Its last facts name its contact and the campaign it was logged in, if any (ADR 0152). The event also says
 * whether the exchange went with its organization, in which case no member erased it (ADR 0155), and the organizations
 * that still kept it, whose follow-ups no longer count it.
 */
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
