<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewMembers;

/**
 * It changes with the other contexts' needs, never with Accounts' model (ADR 0045, 0047). `reminderMinutesBefore` is
 * null when the member turned their reminders off. `language` is the code of the language the member reads, French
 * when they chose none.
 */
final readonly class MemberResponse
{
    public function __construct(
        public string $id,
        public string $accountId,
        public string $personId,
        public bool $readsPersonalData,
        public bool $administers,
        public ?int $reminderMinutesBefore,
        public ?string $accountName,
        public ?string $accountLogoUrl,
        public string $language,
    ) {
    }
}
