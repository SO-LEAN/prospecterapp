<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

/**
 * An aggregate's optimistic lock (ADR 0181). Its item is written only while it is as its unit of work read it: at the
 * same revision, or still absent.
 */
final readonly class RevisionLock
{
    /**
     * @param array<string, mixed> $values   the values the condition names
     * @param int|null             $revision the revision read, or null when the item was read absent
     */
    private function __construct(public string $condition, public array $values, public ?int $revision)
    {
    }

    /**
     * @param array<string, mixed>|null $read the item as the unit read it, or null when it was absent
     */
    public static function on(?array $read): self
    {
        if (null === $read) {
            return new self('attribute_not_exists(PK)', [], null);
        }

        return self::at(Revision::of($read));
    }

    /**
     * The lock on a revision that the client read (ADR 0187). An item written before revisions existed is at revision 0,
     * whether it has no revision or `app:keys:rebuild` set its revision to 0.
     */
    public static function at(int $revision): self
    {
        if (Revision::NONE === $revision) {
            return new self('attribute_not_exists('.Revision::ATTRIBUTE.') OR '.Revision::ATTRIBUTE.' = :read', [':read' => $revision], $revision);
        }

        return new self(Revision::ATTRIBUTE.' = :read', [':read' => $revision], $revision);
    }
}
