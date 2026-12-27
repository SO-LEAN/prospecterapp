<?php

declare(strict_types=1);

namespace App\Demo;

use App\SignIn\Credentials;
use App\SignIn\SuperAdministrators;

/**
 * The demonstration's super administrator belongs to the user pool's group (ADR 0262).
 */
final readonly class DemoCredentials
{
    public const string PASSWORD = 'password';
    public const array LOGIN_EMAILS = [
        DemoData::PROSPECTOR => 'prospector@solean-it.io',
        DemoData::ASSISTANT => 'assistant@solean-it.io',
        DemoData::NEWCOMER => 'newcomer@solean-it.io',
        DemoData::SUPER_ADMINISTRATOR => 'super-administrator@solean-it.io',
    ];

    public function __construct(private Credentials $credentials, private SuperAdministrators $superAdministrators)
    {
    }

    public function register(): void
    {
        foreach (self::LOGIN_EMAILS as $memberId => $loginEmail) {
            $this->credentials->register($memberId, $loginEmail, self::PASSWORD);
        }

        $this->appointTheSuperAdministrator();
    }

    public function appointTheSuperAdministrator(): void
    {
        $this->superAdministrators->appoint(DemoData::SUPER_ADMINISTRATOR);
    }
}
