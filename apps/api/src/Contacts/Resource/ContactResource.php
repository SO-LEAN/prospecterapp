<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\PersonalData\Resource\PersonContactDetailsResource;
use App\PersonalData\Resource\PersonNameResource;
use App\Prospecting\Resource\ExchangeResource;
use App\Prospecting\Resource\OrganizationResource;
use App\Shared\Resource\ImageResource;
use App\Shared\Resource\RevisionDescription;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A person the account prospects. A member with the right to manage personal data reads them unmasked. The others
 * read them masked (ADR 0031).
 */
final readonly class ContactResource
{
    public const array PROSPECTING_STATUSES = ['neverContacted', 'contacted', 'inConversation'];
    public const string TEMPERATURE_DESCRIPTION = 'How warm the relation is with the contact, on the reader\'s clock, never entered: hot while an open opportunity names them as its interlocutor; then from the last exchange held with them (a call, a meeting or a video call done, or a message received): warm under 15 days, mild up to 1 month, cool up to 3 months, cold beyond; none without an exchange held';
    public const string PROSPECTING_STATUS_DESCRIPTION = 'Where my account stands with the contact, deduced from all the exchanges with them, whatever their organization, never entered: never contacted; contacted, by any exchange; in conversation, once an exchange is held that they sent or that was spoken (a call, a meeting, a video call). Only an organization becomes a client';

    /**
     * @param list<PossibleDuplicateOfContactResource> $possibleDuplicates the contacts they resemble in the same organization, named only to a reader with the right to manage personal data
     */
    public function __construct(
        public string $id,
        public PersonNameResource $name,
        #[OA\Property(description: 'How to address the contact, x when unknown. It is read unmasked, like their name', enum: ['ms', 'mr', 'x'])]
        public string $title,
        public ?string $jobTitle,
        public PersonContactDetailsResource $contactDetails,
        #[OA\Property(description: 'The data are masked, except the contact\'s name, because the reader has no right to read personal data unmasked')]
        public bool $masked,
        #[OA\Property(description: 'The contact\'s picture. It is personal data: a reader without the right to read it unmasked gets none')]
        public ?ImageResource $picture,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public ContactLinksResource $links,
        public array $possibleDuplicates,
        #[OA\Property(description: ExchangeResource::CREATED_BY_AN_AI_DESCRIPTION)]
        public bool $createdByAnAI,
        #[OA\Property(description: RevisionDescription::OF_A_RECORD)]
        public int $revision,
        #[OA\Property(enum: self::PROSPECTING_STATUSES, description: self::PROSPECTING_STATUS_DESCRIPTION)]
        public string $prospectingStatus,
        #[OA\Property(enum: OrganizationResource::TEMPERATURES, description: self::TEMPERATURE_DESCRIPTION)]
        public string $temperature,
        #[OA\Property(description: 'Until when the contact waits for the reader who met them to attach them to an organization (ADR 0146). Absent otherwise', nullable: false)]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public ?ToAttachResource $toAttach = null,
    ) {
    }
}
