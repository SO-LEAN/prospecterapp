<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/** A deal a member declared with an organization, from its discovery to its closing (ADR 0263). */
final readonly class OpportunityResource
{
    public const array STAGES = ['discovery', 'qualification', 'proposal', 'clientInterviews', 'negotiation'];
    public const array LOSS_REASONS = ['price', 'timing', 'anotherCandidateChosen', 'projectAbandoned', 'other'];

    /**
     * @param list<StageEntryResource>     $timeline
     * @param list<LinkedExchangeResource> $exchanges
     */
    public function __construct(
        public string $id,
        public string $name,
        #[OA\Property(description: 'The organization it deals with: the client, or the IT services company that brings the deal')]
        public DealPartyResource $organization,
        #[OA\Property(description: 'The end client, when an IT services company brings the deal')]
        public ?DealPartyResource $endClient,
        #[OA\Property(description: 'The contact it deals with, a contact of its organization')]
        public ?OpportunityInterlocutorResource $interlocutor,
        #[OA\Property(description: 'The stage it reached', enum: self::STAGES)]
        public string $stage,
        #[OA\Property(description: 'The daily rate, in euro cents')]
        public ?int $dailyRate,
        #[OA\Property(description: 'The day it would start, `Y-m-d`', format: 'date')]
        public ?string $startsOn,
        #[OA\Property(description: 'How many days it would last')]
        public ?int $days,
        #[OA\Property(description: 'The daily rate times the days, in euro cents; null without either')]
        public ?int $estimatedAmount,
        #[OA\Property(description: 'What the member wrote to keep its context')]
        public ?string $notes,
        #[OA\Property(description: 'Each stage it entered, in order, and when', type: 'array', items: new OA\Items(ref: new Model(type: StageEntryResource::class)))]
        public array $timeline,
        #[OA\Property(description: 'How it was closed; null while it is open', enum: ['won', 'lost'])]
        public ?string $outcome,
        #[OA\Property(description: 'Why it was lost', enum: self::LOSS_REASONS)]
        public ?string $lossReason,
        #[OA\Property(description: 'What the member said when losing it')]
        public ?string $lossComment,
        #[OA\Property(description: 'When it was won or lost', format: 'date-time')]
        public ?string $closedAt,
        #[OA\Property(description: 'The exchange it was opened from, which is linked to it')]
        public ?string $openedFrom,
        #[OA\Property(description: 'The exchanges its timeline shows, in the order they were linked', type: 'array', items: new OA\Items(ref: new Model(type: LinkedExchangeResource::class)))]
        public array $exchanges,
        #[OA\Property(format: 'date-time')]
        public string $createdAt,
        #[OA\Property(format: 'date-time')]
        public string $modifiedAt,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public OpportunityLinksResource $links,
    ) {
    }
}
