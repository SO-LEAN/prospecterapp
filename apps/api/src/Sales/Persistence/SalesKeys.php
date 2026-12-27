<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

final class SalesKeys
{
    private const string ACCOUNT = 'ACCOUNT';
    private const string OPPORTUNITY = 'OPPORTUNITY';
    private const string EXCHANGES = 'EXCHANGES';
    private const string EXCHANGE = 'EXCHANGE';
    /** sorts after `#` and after every character of an id */
    private const string AFTER_EVERY_ID = '#~';

    public static function account(string $id): string
    {
        return self::ACCOUNT.'#'.$id;
    }

    public static function opportunity(string $id): string
    {
        return self::OPPORTUNITY.'#'.$id;
    }

    public static function exchangesOf(string $account): string
    {
        return self::EXCHANGES.'#'.$account;
    }

    public static function exchange(string $id): string
    {
        return self::EXCHANGE.'#'.$id;
    }

    public static function exchangeOf(string $sortKey): string
    {
        return substr($sortKey, strlen(self::EXCHANGE.'#'));
    }

    /**
     * @return array{string, string} the opportunities' first and last sort keys
     */
    public static function opportunities(): array
    {
        return [self::OPPORTUNITY.'#', self::OPPORTUNITY.self::AFTER_EVERY_ID];
    }
}
