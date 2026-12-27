<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

use App\Shared\Typed;

final class OrganizationFactItem
{
    /**
     * @param array<string, mixed> $item
     *
     * @return array{municipalityCode: ?string, country: ?string}
     */
    public static function localityIn(array $item): array
    {
        return ['municipalityCode' => Typed::stringOrNull($item['municipalityCode'] ?? null), 'country' => Typed::stringOrNull($item['country'] ?? null)];
    }
}
