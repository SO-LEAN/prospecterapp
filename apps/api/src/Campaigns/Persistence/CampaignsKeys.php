<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

final class CampaignsKeys
{
    private const string ACCOUNT = 'ACCOUNT';
    private const string TAGGING = 'TAGGING';
    private const string CAMPAIGN = 'CAMPAIGN';
    private const string ORGANIZATION = 'ORGANIZATION';
    private const string ORGANIZATION_FACT = 'FACT#ORGANIZATION';
    private const string CONTACT_FACT = 'FACT#CONTACT';
    private const string STATUS = 'STATUS';
    /** sorts after `#` and after every character of an id */
    private const string AFTER_EVERY_LINK = '#~';

    public static function account(string $id): string
    {
        return self::ACCOUNT.'#'.$id;
    }

    public static function tagging(string $kind, string $id): string
    {
        return self::TAGGING.'#'.$kind.'#'.$id;
    }

    public static function campaign(string $id): string
    {
        return self::CAMPAIGN.'#'.$id;
    }

    /**
     * @return array{string, string} the campaigns' first and last sort keys
     */
    public static function campaigns(): array
    {
        return [self::CAMPAIGN.'#', self::CAMPAIGN.self::AFTER_EVERY_LINK];
    }

    public static function organizationFact(string $id): string
    {
        return self::ORGANIZATION_FACT.'#'.$id;
    }

    public static function organizationOfFact(string $key): string
    {
        return substr($key, strlen(self::organizationFact('')));
    }

    public static function contactFact(string $id): string
    {
        return self::CONTACT_FACT.'#'.$id;
    }

    public static function link(string $contact, string $organization): string
    {
        return self::contactFact($contact).'#'.self::ORGANIZATION.'#'.$organization;
    }

    /**
     * @return array{string, string} the first and last sort keys of a contact's fact and its links
     */
    public static function factAndLinksOf(string $contact): array
    {
        return [self::contactFact($contact), self::contactFact($contact).self::AFTER_EVERY_LINK];
    }

    /**
     * @return array{string, string} the first and last sort keys of the organizations' facts
     */
    public static function organizationFacts(): array
    {
        return [self::ORGANIZATION_FACT.'#', self::ORGANIZATION_FACT.self::AFTER_EVERY_LINK];
    }

    /**
     * @return array{string, string} the first and last sort keys of the contacts' facts and their links
     */
    public static function contactFacts(): array
    {
        return [self::CONTACT_FACT.'#', self::CONTACT_FACT.self::AFTER_EVERY_LINK];
    }

    /**
     * @return array{string, string} the first and last sort keys of the taggings, without the facts beside them
     */
    public static function taggings(): array
    {
        return [self::TAGGING.'#', self::TAGGING.self::AFTER_EVERY_LINK];
    }

    public static function status(string $kind, string $id): string
    {
        return self::STATUS.'#'.$kind.'#'.$id;
    }

    public static function holderOfStatus(string $kind, string $key): string
    {
        return substr($key, strlen(self::status($kind, '')));
    }

    /**
     * @return array{string, string} the first and last sort keys of the statuses of one kind of holder
     */
    public static function statuses(string $kind): array
    {
        return [self::status($kind, ''), self::STATUS.'#'.$kind.self::AFTER_EVERY_LINK];
    }
}
