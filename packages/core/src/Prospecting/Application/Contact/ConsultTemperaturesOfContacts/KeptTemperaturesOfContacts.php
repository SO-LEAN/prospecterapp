<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultTemperaturesOfContacts;

/**
 * Keeps the answer unchanged, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptTemperaturesOfContacts implements ConsultTemperaturesOfContactsOutput
{
    /**
     * @var array<string, string>
     */
    public private(set) array $temperatures;

    /**
     * @param array<string, string> $temperatures a value of `Temperature` by person id, with every person asked about
     */
    public function present(array $temperatures): void
    {
        $this->temperatures = $temperatures;
    }
}
