<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp;

/**
 * A sign-up as a super administrator sees it: its organization's identity, where it stands, how many times the person
 * signed up, and what the super administrator may decide.
 */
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
