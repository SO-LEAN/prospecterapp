<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp;

final readonly class WhoToFollowUp
{
    /**
     * @param int                          $quietForDays  the days without an exchange held after which an
     *                                                    organization without a next step is to follow up
     * @param list<OrganizationToFollowUp> $organizations the missed calls first, the oldest first, then the
     *                                                    organizations quiet for the longest
     */
    public function __construct(public int $quietForDays, public array $organizations)
    {
    }
}
