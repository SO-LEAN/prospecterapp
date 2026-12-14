<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSheetRetriever;
use Prospecter\Core\Prospecting\Contract\Service\ConsultHeldExchanges\HeldExchangeResponse;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;

/**
 * The held exchanges in Prospecting's published language (ADR 0127). Each one gives the organizations it is still
 * kept for, read once per exchange, and is named by the first one. An exchange kept for no organization any more is
 * about to be erased, so it is left out. An exchange with a contact to attach is kept for no organization until the
 * contact is attached (ADR 0146), so it comes without an organization.
 */
final readonly class PublishedHeldExchanges
{
    public function __construct(private OrganizationSheetRetriever $organizationSheetRetriever)
    {
    }

    /**
     * @param list<HeldExchange> $exchanges
     *
     * @return list<HeldExchangeResponse>
     */
    public function of(array $exchanges): array
    {
        return array_values(array_filter(array_map($this->responseOf(...), $exchanges)));
    }

    private function responseOf(HeldExchange $exchange): ?HeldExchangeResponse
    {
        $organizations = $this->knownOrganizationsOf($exchange);
        $organization = $organizations[0] ?? null;
        if (null === $organization && !self::isWithAContactToAttach($exchange)) {
            return null;
        }

        return new HeldExchangeResponse(
            $exchange->id,
            $exchange->holderId,
            $exchange->status,
            $exchange->channel,
            $exchange->startsAt,
            $exchange->durationInMinutes,
            $exchange->place,
            $exchange->link,
            $exchange->linkRequested,
            $exchange->contactId,
            $organization?->id,
            null === $organization ? null : $organization->corporateName ?? $organization->fullName,
            $exchange->bookedByLink,
            array_map(static fn (OrganizationSheet $known): string => $known->id, $organizations),
        );
    }

    private static function isWithAContactToAttach(HeldExchange $exchange): bool
    {
        return [] === $exchange->organizationIds && null !== $exchange->contactId;
    }

    /**
     * An organization that the account stopped prospecting is gone before its exchanges stop being kept for it.
     *
     * @return list<OrganizationSheet>
     */
    private function knownOrganizationsOf(HeldExchange $exchange): array
    {
        $known = [];
        foreach ($exchange->organizationIds as $id) {
            try {
                $known[] = $this->organizationSheetRetriever->get(new OrganizationId($id));
            } catch (UnknownOrganization) {
                continue;
            }
        }

        return $known;
    }
}
