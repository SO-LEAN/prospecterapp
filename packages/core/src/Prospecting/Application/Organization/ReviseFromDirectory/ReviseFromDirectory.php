<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ReviseFromDirectory;

/**
 * Takes from the company directory the fields a member chose, with the values the directory gave the client. It
 * does not read the directory again. A field left null is not chosen. The address is chosen when one of its parts is
 * given, and then replaced whole.
 */
final readonly class ReviseFromDirectory
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $executedAt,
        public ?string $corporateName = null,
        public ?string $form = null,
        public ?string $siret = null,
        public ?string $street = null,
        public ?string $postalCode = null,
        public ?string $city = null,
        public ?string $country = null,
    ) {
    }
}
