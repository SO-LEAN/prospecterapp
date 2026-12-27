<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations;

final class KeptOrganizationIdentifications implements IdentifyOrganizationsOutput
{
    /** @var list<IdentificationResponse> */
    public private(set) array $identifications = [];

    public function present(array $identifications): void
    {
        $this->identifications = $identifications;
    }
}
