<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Rule;

use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\TagFamily;

final readonly class PredefinedTags
{
    private const array BY_FAMILY = [
        TagFamily::OrganizationType->value => ['REFERRAL_PARTNER', 'IT_SERVICES_FIRM', 'SOFTWARE_VENDOR', 'END_CLIENT', 'RECRUITING_FIRM', 'EMPLOYER_OF_RECORD', 'PARTNER'],
        TagFamily::Relationship->value => ['CLIENT', 'DECISION_MAKER', 'TECH', 'HR', 'PROCUREMENT', 'FORMER_COLLEAGUE', 'REFERRED'],
        TagFamily::Technology->value => [
            'PHP', 'SYMFONY', 'LARAVEL', 'JAVASCRIPT', 'TYPESCRIPT', 'REACT', 'VUE', 'ANGULAR', 'NODE', 'JAVA', 'DOTNET',
            'PYTHON', 'GO', 'AWS', 'AZURE', 'GCP', 'DOCKER', 'KUBERNETES', 'DEVOPS', 'DATA', 'AI',
        ],
    ];

    /**
     * @return array<string, list<string>>
     */
    #[\NoDiscard]
    public static function byFamily(): array
    {
        return array_map(static fn (array $names): array => array_map(static fn (string $name): string => Tag::MARK.$name, $names), self::BY_FAMILY);
    }

    #[\NoDiscard]
    public static function include(string $tag): bool
    {
        return array_any(self::byFamily(), static fn (array $tags): bool => in_array($tag, $tags, true));
    }
}
