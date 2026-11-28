<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\Campaigns\Domain\Event\ContactTaggingStarted;
use Prospecter\Core\Campaigns\Domain\Event\ContactTagsChanged;
use Prospecter\Core\Campaigns\Domain\Event\ContactTagsForgotten;
use Prospecter\Core\Campaigns\Domain\Event\OrganizationTaggingStarted;
use Prospecter\Core\Campaigns\Domain\Event\OrganizationTagsChanged;
use Prospecter\Core\Campaigns\Domain\Event\OrganizationTagsForgotten;
use Prospecter\Core\Campaigns\Domain\Exception\AutomaticTag;
use Prospecter\Core\Campaigns\Domain\Exception\TagAbsent;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Aggregate root: the tags that an account's members put by hand on one of its organizations or contacts. It is
 * Campaigns' source data (ADR 0138). The automatic tags are never among them.
 */
final class Tagging implements ReleasesEvents
{
    use RecordsEvents;

    /** @var list<Tag> sorted by name */
    private array $tags = [];
    private \DateTimeImmutable $modifiedAt;

    private function __construct(
        private readonly AccountId $accountId,
        private readonly Holder $holder,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->modifiedAt = $createdAt;
    }

    public static function of(AccountId $accountId, Holder $holder, MemberId $by, \DateTimeImmutable $at): self
    {
        $tagging = new self($accountId, $holder, $at);
        $tagging->recordThat(match ($holder->kind) {
            HolderKind::Organization => new OrganizationTaggingStarted($accountId, $by, new OrganizationId($holder->id->value), $at),
            HolderKind::Contact => new ContactTaggingStarted($accountId, $by, new ContactId($holder->id->value), $at),
        });

        return $tagging;
    }

    /**
     * A tag already carried is carried once.
     *
     * @param list<Tag> $tags
     *
     * @throws AutomaticTag
     */
    public function tagWith(array $tags, MemberId $by, \DateTimeImmutable $at): void
    {
        array_map(self::ensurePutByHand(...), $tags);

        foreach ($tags as $tag) {
            $this->carry($tag);
        }

        usort($this->tags, static fn (Tag $one, Tag $other): int => strcmp($one->name, $other->name));
        $this->changedBy($by, $at);
    }

    /**
     * @throws TagAbsent
     */
    public function takeOff(Tag $tag, MemberId $by, \DateTimeImmutable $at): void
    {
        if (!$this->carries($tag)) {
            throw TagAbsent::named($tag);
        }

        $this->tags = array_values(array_filter($this->tags, static fn (Tag $carried): bool => !$carried->equals($tag)));
        $this->changedBy($by, $at);
    }

    /**
     * Its holder is gone: a contact that PersonalData forgot, or an organization the account no longer prospects. The
     * tags go once the repository removes the tagging (ADR 0138). No member does it.
     */
    public function forget(\DateTimeImmutable $at): void
    {
        $this->recordThat(match ($this->holder->kind) {
            HolderKind::Organization => new OrganizationTagsForgotten($this->accountId, new OrganizationId($this->holder->id->value), $at),
            HolderKind::Contact => new ContactTagsForgotten($this->accountId, new ContactId($this->holder->id->value), $at),
        });
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function holder(): Holder
    {
        return $this->holder;
    }

    private static function ensurePutByHand(Tag $tag): void
    {
        if ($tag->isAutomatic()) {
            throw AutomaticTag::named($tag);
        }
    }

    private function carry(Tag $tag): void
    {
        if (!$this->carries($tag)) {
            $this->tags[] = $tag;
        }
    }

    private function carries(Tag $tag): bool
    {
        return array_any($this->tags, $tag->equals(...));
    }

    private function changedBy(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->modifiedAt = $at;
        $this->recordThat($this->tagsChanged($by, $at));
    }

    private function tagsChanged(MemberId $by, \DateTimeImmutable $at): DomainEvent
    {
        return match ($this->holder->kind) {
            HolderKind::Organization => new OrganizationTagsChanged($this->accountId, $by, new OrganizationId($this->holder->id->value), $at),
            HolderKind::Contact => new ContactTagsChanged($this->accountId, $by, new ContactId($this->holder->id->value), $at),
        };
    }
}
