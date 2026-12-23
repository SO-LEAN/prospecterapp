<?php

declare(strict_types=1);

namespace App\Connectors\Google;

use App\Shared\Typed;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class GmailPusher implements UserInterface
{
    public const string ROLE = 'ROLE_GMAIL_PUSHER';

    public function __construct(private string $account)
    {
    }

    public function getRoles(): array
    {
        return [self::ROLE];
    }

    public function getUserIdentifier(): string
    {
        return Typed::filledString($this->account);
    }
}
