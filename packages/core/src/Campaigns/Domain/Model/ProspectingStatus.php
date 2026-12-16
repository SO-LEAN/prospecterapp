<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

/**
 * Where the account stands with an organization or a contact, as Prospecting tells it. Campaigns only makes it a tag,
 * to find them: no rule of Campaigns reads it (ADR 0138).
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
     * Every tag of an organization's status, in the order the statuses advance: #NEVER_CONTACTED, #CONTACTED,
     * #IN_CONVERSATION, then #CUSTOMER.
     *
     * @return list<Tag>
     */
    #[\NoDiscard]
    public static function everyTag(): array
    {
        return array_map(static fn (self $status): Tag => $status->tag(), self::cases());
    }

    /**
     * Every tag of a contact's status: the same, without #CUSTOMER, since a contact is never a client.
     *
     * @return list<Tag>
     */
    #[\NoDiscard]
    public static function everyTagOfAContact(): array
    {
        return array_values(array_filter(self::everyTag(), static fn (Tag $tag): bool => !$tag->equals(self::Client->tag())));
    }

    /**
     * #NEVER_CONTACTED, #CONTACTED, #IN_CONVERSATION, or #CUSTOMER for a client.
     */
    #[\NoDiscard]
    public function tag(): Tag
    {
        return Tag::written(self::TAGS[$this->value]);
    }

    /**
     * Whether the name is a status tag's, without its `#`.
     */
    #[\NoDiscard]
    public static function namesATag(string $name): bool
    {
        return in_array(Tag::MARK.$name, self::TAGS, true);
    }
}
