<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\NoteOrganizationToDo;

final readonly class NoteOrganizationToDo
{
    /**
     * @param string      $dueOn `Y-m-d`
     * @param string|null $dueAt `H:i`
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $organizationId,
        public string $text,
        public string $dueOn,
        public ?string $dueAt,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
