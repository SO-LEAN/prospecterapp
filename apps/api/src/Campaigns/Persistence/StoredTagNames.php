<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Renames tags where the Campaigns table stores them: the taggings, sorted by name, and the tags the campaigns target.
 * Each item is written back on its own, and only when it holds a name to rename: a run stopped midway carries on, and a
 * second run writes nothing. An item changed since it was read is read again and renamed again, so no change is lost.
 */
final readonly class StoredTagNames
{
    private const string TAGGING = 'tagging';
    private const string CAMPAIGN = 'campaign';

    public function __construct(#[Target] private Table $campaignsTable)
    {
    }

    /**
     * @param array<string, string> $newNames each new name by its current one, without the #
     */
    public function rename(array $newNames): void
    {
        foreach ($this->campaignsTable->scan(CampaignsKeys::account('')) as $item) {
            $this->renameIn($item, $newNames);
        }
    }

    /**
     * @param array<string, mixed>  $item     a tagging or a campaign as read, which may have changed since
     * @param array<string, string> $newNames
     */
    public function renameIn(array $item, array $newNames): void
    {
        $this->renameInDocument($item, self::TAGGING, $newNames);
        $this->renameInDocument($item, self::CAMPAIGN, $newNames);
    }

    /**
     * @param array<string, mixed>  $item
     * @param array<string, string> $newNames
     */
    private function renameInDocument(array $item, string $document, array $newNames): void
    {
        if (!isset($item[$document])) {
            return;
        }

        $stored = Typed::document($item[$document]);
        $tags = Typed::strings($stored['tags']);
        $renamed = self::renamed($tags, $newNames, self::TAGGING === $document);

        if ($renamed === $tags) {
            return;
        }

        $pk = Typed::string($item['PK']);
        $sk = Typed::string($item['SK']);

        try {
            $this->campaignsTable->transact([$this->campaignsTable->replacing(
                ['PK' => $pk, 'SK' => $sk] + array_replace($item, [$document => ['tags' => $renamed] + $stored]),
                '#document.tags = :read',
                [':read' => $tags],
                ['#document' => $document],
            )]);
        } catch (ConditionFailed) {
            $this->renameInDocument($this->campaignsTable->item($pk, $sk) ?? [], $document, $newNames);
        }
    }

    /**
     * @param list<string>          $tags
     * @param array<string, string> $newNames
     *
     * @return list<string>
     */
    private static function renamed(array $tags, array $newNames, bool $sorted): array
    {
        $renamed = array_values(array_unique(array_map(static fn (string $tag): string => $newNames[$tag] ?? $tag, $tags)));

        if ($sorted) {
            sort($renamed, SORT_STRING);
        }

        return $renamed;
    }
}
