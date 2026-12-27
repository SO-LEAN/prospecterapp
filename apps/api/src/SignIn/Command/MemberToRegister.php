<?php

declare(strict_types=1);

namespace App\SignIn\Command;

final readonly class MemberToRegister
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        public string $administratorEmail,
        public string $email,
        public array $roles,
        public ?string $password,
    ) {
    }
}
