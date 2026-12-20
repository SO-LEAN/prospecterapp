<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign;

use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Application\RecipientInSheet;
use Prospecter\Core\Campaigns\Domain\Rule\CampaignProgress;

/**
 * A campaign as the member reads it alone. It counts the contacts it targets now, and asks `CampaignProgress` how many
 * recipients were processed on the reader's day.
 */
final readonly class CampaignDetail
{
    /**
     * @param list<ContactTagSources> $contacts every contact the account keeps, read only when the campaign follows the
     *                                          tags
     */
    public function __construct(
        public CampaignSheet $sheet,
        private array $contacts,
    ) {
    }

    #[\NoDiscard]
    public function targeted(): int
    {
        return CampaignTargets::counted([$this->sheet], $this->contacts)[$this->sheet->id];
    }

    /**
     * @param \DateTimeZone $clock the reader's clock, on which their day is read
     */
    #[\NoDiscard]
    public function processedOnTheDayOf(\DateTimeImmutable $at, \DateTimeZone $clock): int
    {
        return CampaignProgress::processedOnTheDayOf($at, $clock, array_values(array_map(static fn (RecipientInSheet $recipient): ?\DateTimeImmutable => $recipient->processedAt, $this->sheet->recipients)));
    }
}
