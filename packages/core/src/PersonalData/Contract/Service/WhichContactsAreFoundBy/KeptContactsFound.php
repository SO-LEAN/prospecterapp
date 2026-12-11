<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy;

/**
 * Keeps the answer as it is, for a client that reads it rather than shows it (ADR 0085).
 */
final class KeptContactsFound implements WhichContactsAreFoundByOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $contactIds = [];

    /**
     * @param list<string> $contactIds
     */
    public function present(array $contactIds): void
    {
        $this->contactIds = $contactIds;
    }
}
