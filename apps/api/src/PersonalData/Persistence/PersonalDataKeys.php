<?php

declare(strict_types=1);

namespace App\PersonalData\Persistence;

use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;

final class PersonalDataKeys
{
    public const string PERSON = 'PERSON';
    public const string FIRST_NAME = 'FIRST_NAME';
    public const string EMAIL = 'EMAIL';
    public const string REFERENCE = 'REFERENCE';

    public static function person(string $id): string
    {
        return self::PERSON.'#'.$id;
    }

    public static function idOf(string $key): string
    {
        return substr($key, strlen(self::person('')));
    }

    public static function scopeOf(AccountId $accountId, Purpose $purpose): string
    {
        return $accountId->value.'#'.$purpose->value;
    }

    public static function contactsOf(string $accountId): string
    {
        return self::listOf(new AccountId($accountId), Purpose::Prospecting);
    }

    public static function listOf(AccountId $accountId, Purpose $purpose): string
    {
        return sprintf('ACCOUNT#%s#%s', $accountId->value, $purpose->value);
    }

    public static function ofResemblance(string $accountId, string $key): string
    {
        return sprintf('RESEMBLANCE#%s#%s', $accountId, $key);
    }

    public static function email(AccountId $accountId, Purpose $purpose, string $email): string
    {
        return sprintf('%s#%s#%s#%s', self::EMAIL, $accountId->value, $purpose->value, $email);
    }

    public static function reference(AccountId $accountId, ExternalReference $reference): string
    {
        return sprintf('%s#%s#%s', self::REFERENCE, $accountId->value, $reference->key());
    }
}
