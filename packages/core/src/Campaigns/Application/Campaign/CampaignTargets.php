<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign;

use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Domain\Model\ContactTags;
use Prospecter\Core\Campaigns\Domain\Model\TagSelection;

/**
 * Counts the contacts each campaign targets (ADR 0144). A draft targets the contacts that carry its tags now, except
 * the contacts to attach, which no campaign keeps. Every contact's tags are derived once for all the campaigns counted.
 * A frozen campaign targets its recipients.
 */
final class CampaignTargets
{
    /**
     * @param list<CampaignSheet>     $campaigns
     * @param list<ContactTagSources> $contacts  every contact the account keeps, read when a draft is counted
     *
     * @return array<string, int> by campaign id
     */
    #[\NoDiscard]
    public static function counted(array $campaigns, array $contacts): array
    {
        $tags = array_map(static fn (ContactTagSources $contact): ContactTags => $contact->tags(), $contacts);
        $counted = [];

        foreach ($campaigns as $campaign) {
            $counted[$campaign->id] = $campaign->followsTheTags ? self::carryingAll($campaign->targetedTags, $tags) : count($campaign->recipients);
        }

        return $counted;
    }

    /**
     * @param list<string>      $tags
     * @param list<ContactTags> $contacts
     */
    private static function carryingAll(array $tags, array $contacts): int
    {
        $targeted = TagSelection::of($tags);

        return count(array_filter($contacts, static fn (ContactTags $contact): bool => $contact->isTargetedBy($targeted)));
    }
}
