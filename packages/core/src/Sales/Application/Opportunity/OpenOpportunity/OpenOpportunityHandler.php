<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity;

use Prospecter\Core\Sales\Domain\Exception\ExchangeWithoutOrganization;
use Prospecter\Core\Sales\Domain\Exception\UnknownExchange;
use Prospecter\Core\Sales\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\DealParty;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\OpeningExchange;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\Sales\Domain\Port\OpeningExchanges;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class OpenOpportunityHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Sellers $sellers,
        private DealOrganizations $organizations,
        private Interlocutors $interlocutors,
        private OpeningExchanges $exchanges,
        private Events $events,
    ) {
    }

    public function __invoke(OpenOpportunity $command): void
    {
        $member = new MemberId($command->memberId);
        $gesture = new Gesture($this->sellers->accountOf($member), $member, $command->executedAt);
        $opening = null === $command->exchangeId ? null : $this->openingExchange($gesture->accountId, new ExchangeId($command->exchangeId));
        $organization = self::organizationOf($command, $opening);
        $endClient = null === $command->endClientId ? null : new OrganizationId($command->endClientId);
        $names = $this->organizations->namesAmong($gesture->accountId, null === $endClient ? [$organization] : [$organization, $endClient]);
        $interlocutor = null === $command->interlocutorId ? $opening?->contact : new ContactId($command->interlocutorId);
        $deal = new Deal(
            OpportunityName::of($command->name),
            self::party($organization, $names),
            null === $endClient ? null : self::party($endClient, $names),
            $interlocutor,
            Engagement::of($command->dailyRate, $command->startsOn, $command->days),
            $opening?->id,
        );
        $opportunity = Opportunity::open($gesture, new OpportunityId($command->opportunityId), $deal, $this->interlocutors);
        $this->opportunities->save($opportunity);
        $this->publishWhatHappenedTo($opportunity);
    }

    /**
     * @throws UnknownExchange
     */
    private function openingExchange(AccountId $accountId, ExchangeId $exchange): OpeningExchange
    {
        return $this->exchanges->exchange($accountId, $exchange) ?? throw UnknownExchange::identifiedBy($exchange);
    }

    /**
     * The organization the member names, or else the first one that keeps the exchange the opportunity is opened from.
     *
     * @throws ExchangeWithoutOrganization
     */
    private static function organizationOf(OpenOpportunity $command, ?OpeningExchange $opening): OrganizationId
    {
        return match (true) {
            null !== $command->organizationId => new OrganizationId($command->organizationId),
            null === $opening => throw new \InvalidArgumentException('An opportunity is opened with an organization or from an exchange'),
            default => $opening->organization ?? throw ExchangeWithoutOrganization::refused($opening->id),
        };
    }

    /**
     * @param array<string, string> $names the name of each organization the account prospects, by its id
     *
     * @throws UnknownOrganization when the account does not prospect it
     */
    private static function party(OrganizationId $organization, array $names): DealParty
    {
        return new DealParty($organization, $names[$organization->value] ?? throw UnknownOrganization::identifiedBy($organization));
    }
}
