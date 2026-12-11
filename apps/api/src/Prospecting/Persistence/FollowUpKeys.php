<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

/**
 * The keys of the organizations' follow-ups: an account's follow-ups share its partition, one per organization.
 */
final class FollowUpKeys
{
    public static function ofAccount(string $accountId): string
    {
        return 'FOLLOW_UPS#'.$accountId;
    }

    public static function organization(string $organization): string
    {
        return OrganizationKeys::organization($organization);
    }
}
