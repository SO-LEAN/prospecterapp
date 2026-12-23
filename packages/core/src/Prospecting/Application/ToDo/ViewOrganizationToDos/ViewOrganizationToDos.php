<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewOrganizationToDos;

final readonly class ViewOrganizationToDos
{
    public function __construct(
        public string $organizationId,
    ) {
    }
}
