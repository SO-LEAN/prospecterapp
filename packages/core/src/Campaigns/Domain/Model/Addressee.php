<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class Addressee
{
    public function __construct(
        public ?string $firstName,
        public ?string $lastName,
        public string $title,
        public ?string $organization,
        public ?string $jobTitle,
    ) {
    }

    #[\NoDiscard]
    public function name(): string
    {
        return trim(sprintf('%s %s', $this->firstName, $this->lastName));
    }

    #[\NoDiscard]
    public function salutation(): string
    {
        return match ($this->title) {
            'ms' => 'Madame',
            'mr' => 'Monsieur',
            default => '',
        };
    }
}
