<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Language\Language;

final readonly class Addressee
{
    /** how a message addresses a contact by their title, by language */
    private const array SALUTATIONS = [
        'fr' => ['ms' => 'Madame', 'mr' => 'Monsieur'],
        'en' => ['ms' => 'Ms.', 'mr' => 'Mr.'],
    ];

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
    public function salutation(Language $language): string
    {
        return self::SALUTATIONS[$language->code()][$this->title] ?? '';
    }
}
