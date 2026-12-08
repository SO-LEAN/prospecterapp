<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\Fingerprinted;
use Prospecter\Core\Prospecting\Domain\Model\FirstCampaignExchange;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class InMemoryExchangeRepository implements ExchangeRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function get(ExchangeId $id): Exchange
    {
        return $this->database->exchange((string) $id) ?? throw UnknownExchange::identifiedBy($id);
    }

    public function save(Exchange $exchange): void
    {
        $this->database->storeExchange($exchange);
    }

    public function remove(Exchange $exchange): void
    {
        $this->database->forgetExchange((string) $exchange->id());
        $this->database->eraseFingerprintOf($exchange);
    }

    public function fingerprinted(AccountId $accountId, ExchangeFingerprint $fingerprint): ?Fingerprinted
    {
        return $this->database->fingerprinted($accountId, $fingerprint);
    }

    public function forgetFingerprintsOf(AccountId $accountId, ContactId $contact): void
    {
        $this->database->forgetFingerprintsOf($accountId, $contact);
    }

    /**
     * The exchanges kept for this organization, for the scenarios and the other doubles.
     *
     * @return list<Exchange>
     */
    public function keptFor(OrganizationId $organization): array
    {
        return array_values(array_filter($this->database->exchanges(), static fn (Exchange $exchange): bool => array_any(StateOf::the($exchange)->listOf('keptFor', OrganizationId::class), $organization->equals(...))));
    }

    /**
     * The account's exchanges with the contact, for the scenarios and the other doubles.
     *
     * @return list<Exchange>
     */
    public function withContact(ContactId $contact, AccountId $accountId): array
    {
        return array_values(array_filter($this->database->exchanges(), static fn (Exchange $exchange): bool => true === StateOf::the($exchange)->objectOrNull('contact', ContactId::class)?->equals($contact) && $exchange->accountId()->equals($accountId)));
    }

    /**
     * @param list<ContactId> $contacts
     *
     * @return list<FirstCampaignExchange>
     */
    public function firstExchangesOf(AccountId $accountId, CampaignId $campaign, array $contacts): array
    {
        return array_values(array_filter(array_map(fn (ContactId $contact): ?FirstCampaignExchange => $this->firstExchangeOf($accountId, $campaign, $contact), $contacts)));
    }

    private function firstExchangeOf(AccountId $accountId, CampaignId $campaign, ContactId $contact): ?FirstCampaignExchange
    {
        $moments = array_map(
            static fn (Exchange $exchange): \DateTimeImmutable => StateOf::the($exchange)->object('facts', ExchangeFacts::class)->occurredAt,
            array_filter($this->withContact($contact, $accountId), static fn (Exchange $exchange): bool => true === StateOf::the($exchange)->objectOrNull('campaign', CampaignId::class)?->equals($campaign)),
        );

        return [] === $moments ? null : new FirstCampaignExchange($contact, min($moments));
    }

    public function ofCampaign(AccountId $accountId, CampaignId $campaign): array
    {
        return array_values(array_filter($this->database->exchanges(), static fn (Exchange $exchange): bool => $exchange->accountId()->equals($accountId) && true === StateOf::the($exchange)->objectOrNull('campaign', CampaignId::class)?->equals($campaign)));
    }
}
