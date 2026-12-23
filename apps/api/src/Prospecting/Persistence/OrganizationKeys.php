<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

final class OrganizationKeys
{
    public const string ORGANIZATION = 'ORGANIZATION';
    public const string EMAIL = 'EMAIL';
    public const string SIRET = 'SIRET';
    public const string REFERENCE = 'REFERENCE';
    public const string WEBSITE = 'WEBSITE';
    public const string CITY = 'CITY';

    public static function organization(string $id): string
    {
        return self::ORGANIZATION.'#'.$id;
    }

    public static function idOf(string $key): string
    {
        return substr($key, strlen(self::organization('')));
    }

    public static function ofAccount(string $accountId): string
    {
        return 'ACCOUNT#'.$accountId;
    }

    public static function holding(string $id): string
    {
        return 'HOLDING#'.$id;
    }

    public static function contact(string $person): string
    {
        return 'CONTACT#'.$person;
    }

    public static function ofEmailDomain(string $accountId, string $domain): string
    {
        return sprintf('EMAIL_DOMAIN#%s#%s', $accountId, $domain);
    }

    public static function ofResemblance(string $accountId, string $key): string
    {
        return sprintf('RESEMBLANCE#%s#%s', $accountId, $key);
    }

    public static function toLocate(string $accountId): string
    {
        return 'TO_LOCATE#'.$accountId;
    }

    public static function reservation(string $kind, string $accountId, string $value): string
    {
        return sprintf('%s#%s#%s', $kind, $accountId, $value);
    }
}
