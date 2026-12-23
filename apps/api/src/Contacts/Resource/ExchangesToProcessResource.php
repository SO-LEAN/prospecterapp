<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class ExchangesToProcessResource
{
    /**
     * @param list<DayExchangeResource>     $items            the oldest first
     * @param list<ToDoToProcessResource>   $toDos            the most overdue first
     * @param list<ContactToAttachResource> $contactsToAttach
     */
    public function __construct(
        public array $items,
        #[OA\Property(description: 'The open to-dos due on the day of the reading, on the reader\'s clock, or on the days before, the most overdue first. There are none without the right to manage personal data')]
        public array $toDos,
        #[OA\Property(description: 'The contacts the member met who wait for the member to attach them to an organization. The first to be erased comes first (ADR 0146)')]
        public array $contactsToAttach,
        #[OA\Property(description: 'How many of the account\'s organizations are to follow up after 14 quiet days, as `GET /api/me/organizations-to-follow-up` lists them')]
        public int $toFollowUp,
        #[OA\Property(description: 'How many of the account\'s open opportunities sleep after 14 days without activity, as `GET /api/me/sleeping-opportunities` lists them')]
        public int $sleepingOpportunities,
        #[SerializedName('_links')]
        public ExchangesToProcessLinksResource $links,
    ) {
    }
}
