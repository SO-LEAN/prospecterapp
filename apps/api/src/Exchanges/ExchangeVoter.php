<?php

declare(strict_types=1);

namespace App\Exchanges;

use App\Security\AccountResourceVoter;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\KeptExchange;

/**
 * @extends AccountResourceVoter<ExchangeDetail|KeptExchange>
 */
final class ExchangeVoter extends AccountResourceVoter
{
    public const string ACCESS = 'EXCHANGE_ACCESS';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ACCESS === $attribute && ($subject instanceof ExchangeDetail || $subject instanceof KeptExchange);
    }

    protected function accountOf(object $subject): string
    {
        return $subject instanceof KeptExchange ? $subject->exchange->accountId : $subject->accountId;
    }

    protected function unknownReason(): string
    {
        return 'unknownExchange';
    }
}
