<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp;

final readonly class ListedSignUp
{
    /**
     * @param string       $status          a `SignUpStatus` value
     * @param list<string> $possibleIntents the names of the decisions it offers: Accept, Refuse, Freeze
     */
    public function __construct(
        public string $id,
        public ?string $organizationCorporateName,
        public ?string $organizationForm,
        public string $status,
        public int $attempts,
        public array $possibleIntents,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
    ) {
    }
}
