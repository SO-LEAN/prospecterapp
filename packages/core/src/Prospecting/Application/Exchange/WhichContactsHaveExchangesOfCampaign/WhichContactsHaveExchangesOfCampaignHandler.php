<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\WhichContactsHaveExchangesOfCampaign;

use Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign\ContactFirstExchange;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign\WhichContactsHaveExchangesOfCampaign;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign\WhichContactsHaveExchangesOfCampaignOutput;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign\WhichContactsHaveExchangesOfCampaignService;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\FirstCampaignExchange;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class WhichContactsHaveExchangesOfCampaignHandler implements QueryHandler, WhichContactsHaveExchangesOfCampaignService
{
    public function __construct(private ExchangeRepository $exchanges)
    {
    }

    public function __invoke(WhichContactsHaveExchangesOfCampaign $query, WhichContactsHaveExchangesOfCampaignOutput $output): void
    {
        $contacts = array_map(static fn (string $id): ContactId => new ContactId($id), $query->contactIds);
        $firstExchanges = $this->exchanges->firstExchangesOf(new AccountId($query->accountId), new CampaignId($query->campaignId), $contacts);

        $output->present(array_map(static fn (FirstCampaignExchange $exchange): ContactFirstExchange => new ContactFirstExchange($exchange->contact->value, $exchange->at), $firstExchanges));
    }
}
