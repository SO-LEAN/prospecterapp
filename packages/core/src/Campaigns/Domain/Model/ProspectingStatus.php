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
