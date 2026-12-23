<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

final class AccountsKeys
{
    public const string ACCOUNT = 'ACCOUNT';
    public const string MEMBER = 'MEMBER';
    public const string SIGN_UP = 'SIGN_UP';
    public const string ROLES = 'ROLES';
    public const string ALL_ACCOUNTS = 'ACCOUNTS';

    public static function account(string $id): string
    {
        return self::ACCOUNT.'#'.$id;
    }

    public static function member(string $id): string
    {
        return self::MEMBER.'#'.$id;
    }

    public static function membersOf(string $account): string
    {
        return 'MEMBERS#'.$account;
    }

    public static function signUp(string $id): string
    {
        return self::SIGN_UP.'#'.$id;
    }

    /** @param string $list a `SignUpList` value */
    public static function signUpsIn(string $list): string
    {
        return 'SIGN_UPS#'.$list;
    }

    /** @param string $status a `SignUpStatus` value */
    public static function signUpsWith(string $status): string
    {
        return 'SIGN_UPS_WITH#'.$status;
    }
}
