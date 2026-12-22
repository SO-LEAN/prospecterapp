<?php

declare(strict_types=1);

namespace App\Reporting\Persistence;

use Prospecter\Core\Reporting\Domain\Model\ContactFact;
use Prospecter\Core\Reporting\Domain\Model\ExchangeFact;
use Prospecter\Core\Reporting\Domain\Model\Fact;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\Reporting\Domain\Model\OrganizationFact;

final class ReportingKeys
{
    public const string PROJECTION = 'PROJECTION';
    public const string ACTIVE = 'ACTIVE';
    public const string BUILDING = 'BUILDING';
    public const string TOTAL = 'TOTAL';
    public const string EXCHANGES = 'exchanges';
    public const string MONTH = 'MONTH#';
    public const string ORGANIZATIONS = 'organizations';
    public const string REGION = 'REGION#';
    public const string WON_OPPORTUNITIES = 'wonOpportunities';
    public const string LOST_OPPORTUNITIES = 'lostOpportunities';
    public const string OPPORTUNITIES = 'opportunities';
    public const string LOSS = 'LOSS#';
    public const string SECONDS = 'seconds';
    public const string PASSAGES = 'passages';
    public const string STAGE = 'STAGE#';
    private const string FACTS = 'FACTS#';
    private const string FIGURES = 'FIGURES#';
    private const string ORGANIZATION = 'ORGANIZATION#';
    private const string EXCHANGE = 'EXCHANGE#';
    private const string CONTACT = 'CONTACT#';
    private const string OPPORTUNITY = 'OPPORTUNITY#';

    public static function facts(int $version, string $accountId): string
    {
        return self::ofTheVersion($version, self::FACTS).$accountId;
    }

    public static function fact(Fact $fact): string
    {
        return match (true) {
            $fact instanceof OrganizationFact => self::ORGANIZATION,
            $fact instanceof ExchangeFact => self::EXCHANGE,
            $fact instanceof ContactFact => self::CONTACT,
            $fact instanceof OpportunityFact => self::OPPORTUNITY,
            default => throw new \LogicException(sprintf('No item keeps a %s', $fact::class)),
        }.$fact->id->value;
    }

    public static function figures(int $version, string $accountId): string
    {
        return self::ofTheVersion($version, self::FIGURES).$accountId;
    }

    public static function month(Month $month): string
    {
        return self::MONTH.$month->value;
    }

    public static function region(string $code): string
    {
        return self::REGION.$code;
    }

    public static function lossReason(string $reason): string
    {
        return self::LOSS.$reason;
    }

    public static function stage(string $stage): string
    {
        return self::STAGE.$stage;
    }

    /**
     * @return list<string>
     */
    public static function partitionsOf(int $version): array
    {
        return [self::ofTheVersion($version, self::FACTS), self::ofTheVersion($version, self::FIGURES)];
    }

    /**
     * @return list<string>
     */
    public static function partitionsOfEveryVersion(): array
    {
        return [self::FACTS, self::FIGURES];
    }

    public static function versionOf(string $partition): int
    {
        return (int) explode('#', $partition)[1];
    }

    /**
     * The separator after the version keeps version 1 from being a prefix of version 10.
     */
    private static function ofTheVersion(int $version, string $kind): string
    {
        return $kind.$version.'#';
    }
}
