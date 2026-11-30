<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Location;

/**
 * France's municipalities, departments, regions and attraction areas of 50,000 inhabitants or more (INSEE zoning AAV
 * 2020), read from the tables generated from INSEE data (`data/insee-geography.php`, ADR 0142). An address whose
 * country is given and is not French lies in no French municipality, whatever the geocoder found. A municipality
 * outside a big area, or more recent than the tables, lies in no area.
 */
final class InseeGeography
{
    private const array FRENCH_COUNTRIES = ['FR', 'GP', 'MQ', 'GF', 'RE', 'YT'];
    private const string OVERSEAS = '97';
    private const int DEPARTMENT_LENGTH = 2;
    private const int OVERSEAS_DEPARTMENT_LENGTH = 3;
    private const string TABLES = __DIR__.'/../../../../data/insee-geography.php';

    /** @var array{areas: array<string>, municipalities: array<string>, departments: array<string>, regions: array<string>}|null read once */
    private static ?array $tables = null;

    /**
     * The French municipality the INSEE code names. None abroad, without a code, or for a code whose department the
     * tables don't know.
     */
    #[\NoDiscard]
    public static function municipality(?string $municipalityCode, ?string $country): ?FrenchMunicipality
    {
        if (null === $municipalityCode || !self::isFrench($country)) {
            return null;
        }

        $tables = self::tables();
        $department = self::departmentOf($municipalityCode);
        $region = $tables['departments'][$department] ?? null;
        $area = $tables['municipalities'][$municipalityCode] ?? null;

        return null === $region ? null : new FrenchMunicipality(
            $department,
            new FrenchRegion($region, $tables['regions'][$region]),
            null === $area ? null : $tables['areas'][$area],
        );
    }

    /**
     * @return array<string> the attraction areas' names
     */
    #[\NoDiscard]
    public static function areas(): array
    {
        return self::tables()['areas'];
    }

    /**
     * @return array<string> the regions' names
     */
    #[\NoDiscard]
    public static function regions(): array
    {
        return self::tables()['regions'];
    }

    private static function isFrench(?string $country): bool
    {
        return null === $country || in_array(mb_strtoupper($country), self::FRENCH_COUNTRIES, true);
    }

    private static function departmentOf(string $municipalityCode): string
    {
        return substr($municipalityCode, 0, str_starts_with($municipalityCode, self::OVERSEAS) ? self::OVERSEAS_DEPARTMENT_LENGTH : self::DEPARTMENT_LENGTH);
    }

    /**
     * @return array{areas: array<string>, municipalities: array<string>, departments: array<string>, regions: array<string>}
     */
    private static function tables(): array
    {
        return self::$tables ??= self::read(require self::TABLES);
    }

    /**
     * @return array{areas: array<string>, municipalities: array<string>, departments: array<string>, regions: array<string>}
     */
    private static function read(mixed $tables): array
    {
        return [
            'areas' => self::labels($tables, 'areas'),
            'municipalities' => self::labels($tables, 'municipalities'),
            'departments' => self::labels($tables, 'departments'),
            'regions' => self::labels($tables, 'regions'),
        ];
    }

    /**
     * @return array<string> by code
     */
    private static function labels(mixed $tables, string $table): array
    {
        $labels = is_array($tables) ? $tables[$table] ?? null : null;

        return is_array($labels)
            ? array_map(static fn (mixed $label): string => is_string($label) ? $label : throw new \LogicException(sprintf('The table %s of %s holds no label', $table, self::TABLES)), $labels)
            : throw new \LogicException(sprintf('%s has no table %s', self::TABLES, $table));
    }
}
