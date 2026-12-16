<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

/**
 * The keys of the follow-ups: an account's organizations' follow-ups share one partition, one per organization, and
 * its contacts' follow-ups share another, one per contact.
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

    public static function ofContactsOf(string $accountId): string
    {
        return 'CONTACT_FOLLOW_UPS#'.$accountId;
    }

    public static function contact(string $contact): string
    {
        return 'CONTACT#'.$contact;
    }
}
