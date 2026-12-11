<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

/**
 * The keys of Sales' table: each account's opportunities in its partition (ADR 0263).
 */
final class SalesKeys
{
    private const string ACCOUNT = 'ACCOUNT';
    private const string OPPORTUNITY = 'OPPORTUNITY';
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

    /**
     * @return array{string, string} the opportunities' first and last sort keys
     */
    public static function opportunities(): array
    {
        return [self::OPPORTUNITY.'#', self::OPPORTUNITY.self::AFTER_EVERY_ID];
    }
}
