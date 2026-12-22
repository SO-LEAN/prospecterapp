<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Until a contact is attached, only the member who met them deals with them (ADR 0146).
 */
final readonly class HoldersOfContactsToAttach
{
    /**
     * @param array<string, MemberId> $holders by person id
     */
    public function __construct(public array $holders)
    {
    }

    /**
     * @return array<string, MemberId> by person id
     */
    public function otherThan(MemberId $asker): array
    {
        return array_filter($this->holders, static fn (MemberId $holder): bool => !$holder->equals($asker));
    }
}
