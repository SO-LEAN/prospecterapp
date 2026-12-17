<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

/**
 * The keys of the Accounts table's items. The repositories write them and the retrievers read them (ADR 0088), so
 * both use one format.
 */
final class AccountsKeys
{
    public const string ACCOUNT = 'ACCOUNT';
    public const string MEMBER = 'MEMBER';
    public const string SIGN_UP = 'SIGN_UP';
    /** the sort key of an account's roles item, under `MEMBERS#<account>`: its revision moves at each change of roles */
    public const string ROLES = 'ROLES';
    /** every account, listed in `GSI1` by its id */
    public const string ALL_ACCOUNTS = 'ACCOUNTS';

    public static function account(string $id): string
    {
        return self::ACCOUNT.'#'.$id;
    }

    public static function member(string $id): string
    {
        return self::MEMBER.'#'.$id;
    }

    /**
     * An account's members, listed in `GSI1` by their ids.
     */
    public static function membersOf(string $account): string
    {
        return 'MEMBERS#'.$account;
    }

    public static function signUp(string $id): string
    {
        return self::SIGN_UP.'#'.$id;
    }

    /**
     * The sign-ups of one list (a `SignUpList` value), listed in `GSI1` by their ids.
     */
    public static function signUpsIn(string $list): string
    {
        return 'SIGN_UPS#'.$list;
    }

    /**
     * The sign-ups that stand in one status (a `SignUpStatus` value), listed in `GSI2` by their ids.
     */
    public static function signUpsWith(string $status): string
    {
        return 'SIGN_UPS_WITH#'.$status;
    }
}
