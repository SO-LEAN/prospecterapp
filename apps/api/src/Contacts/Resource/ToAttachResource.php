<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * Until when a contact waits for the member who met them to attach them. That member is the one reading the
 * contact's page (ADR 0146).
 */
final readonly class ToAttachResource
{
    public function __construct(
        #[OA\Property(description: 'Their last meeting with the member, past or to come')]
        public \DateTimeImmutable $lastMeetingAt,
        #[OA\Property(description: 'The moment from which they are erased if nobody attaches them')]
        public \DateTimeImmutable $erasableFrom,
        /** @var list<ColleagueResource> */
        #[OA\Property(description: 'The colleagues who may hold the contact from the member: those of the account with the right to manage personal data (ADR 0146)')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => false])]
        public array $colleagues = [],
    ) {
    }

    /**
     * @param list<ColleagueResource> $colleagues
     */
    public function transferableTo(array $colleagues): self
    {
        return new self($this->lastMeetingAt, $this->erasableFrom, $colleagues);
    }
}
