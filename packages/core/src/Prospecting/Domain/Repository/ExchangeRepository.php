<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Repository;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\Fingerprinted;
use Prospecter\Core\Prospecting\Domain\Model\FirstCampaignExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ExchangeRepository
{
    /**
     * @throws UnknownExchange
     */
    public function get(ExchangeId $id): Exchange;

    public function save(Exchange $exchange): void;

    public function remove(Exchange $exchange): void;

    /**
     * The exchange the account logged under this fingerprint, whether erased since or not (ADR 0166).
     */
    public function fingerprinted(AccountId $accountId, ExchangeFingerprint $fingerprint): ?Fingerprinted;

    /**
     * The fingerprints of the account's exchanges with the contact, erased or not. They are forgotten with the contact.
     */
    public function forgetFingerprintsOf(AccountId $accountId, ContactId $contact): void;

    /**
     * The first exchange in the campaign of each of these contacts with whom the account has one (ADR 0195, 0261).
     *
     * @param list<ContactId> $contacts
     *
     * @return list<FirstCampaignExchange>
     */
    public function firstExchangesOf(AccountId $accountId, CampaignId $campaign, array $contacts): array;

    /**
     * The account's exchanges logged for the campaign.
     *
     * @return list<Exchange>
     */
    public function ofCampaign(AccountId $accountId, CampaignId $campaign): array;
}
