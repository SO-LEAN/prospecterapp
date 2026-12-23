<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

interface ArrangeContactsService
{
    public function __invoke(ArrangeContacts $query, ArrangeContactsOutput $output): void;
}
