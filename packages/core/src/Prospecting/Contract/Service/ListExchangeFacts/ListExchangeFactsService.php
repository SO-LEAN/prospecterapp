<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts;

interface ListExchangeFactsService
{
    public function __invoke(ListExchangeFacts $query, ListExchangeFactsOutput $output): void;
}
