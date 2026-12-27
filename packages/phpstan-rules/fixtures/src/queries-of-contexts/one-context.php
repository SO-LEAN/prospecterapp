<?php

declare(strict_types=1);

namespace App\Fixtures;

use Prospecter\Core\Prospecting\Application\Timeline\ViewTimeline\ViewTimeline;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizationsOfContacts\NameOrganizationsOfContacts;

final readonly class AsksOneContext
{
    public function organizations(): NameOrganizationsOfContacts
    {
        return new NameOrganizationsOfContacts('account', ['person']);
    }

    public function timeline(): ViewTimeline
    {
        return new ViewTimeline(prospectorId: 'prospector', personId: 'person', asOf: new \DateTimeImmutable('2026-11-27'));
    }
}
