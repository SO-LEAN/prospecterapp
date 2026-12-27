<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

/**
 * Campaigns only turns a holder's status into a tag that finds the holder: no rule of Campaigns reads it (ADR 0138).
 */
enum ProspectingStatus: string
{
    case NeverContacted = 'neverContacted';
    case Contacted = 'contacted';
    case InConversation = 'inConversation';
    case Client = 'client';

    private const array TAGS = [
        'neverContacted' => '#NEVER_CONTACTED',
        'contacted' => '#CONTACTED',
        'inConversation' => '#IN_CONVERSATION',
        'client' => '#CUSTOMER',
    ];

    /**
     * @return list<Tag>
     */
    #[\NoDiscard]
    public static function everyTag(): array
    {
        return array_map(static fn (self $status): Tag => $status->tag(), self::cases());
    }

    /**
     * A contact is never a client.
     *
     * @return list<Tag>
     */
    #[\NoDiscard]
    public static function everyTagOfAContact(): array
    {
        return array_values(array_filter(self::everyTag(), static fn (Tag $tag): bool => !$tag->equals(self::Client->tag())));
    }

    #[\NoDiscard]
    public function tag(): Tag
    {
        return Tag::written(self::TAGS[$this->value]);
    }

    #[\NoDiscard]
    public static function namesATag(string $name): bool
    {
        return in_array(Tag::MARK.$name, self::TAGS, true);
    }
}
