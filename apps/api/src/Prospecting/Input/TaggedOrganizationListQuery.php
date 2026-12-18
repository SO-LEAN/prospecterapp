<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The query of the search by tags. It takes the same order and filters as the search by text.
 */
final readonly class TaggedOrganizationListQuery
{
    private const string SEPARATOR = ',';

    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        #[OA\Property(description: 'The chosen tags, 1 to 5. Give their names without their mark, separated by commas', example: 'ESN,67')]
        public string $tags = '',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
        #[Assert\Choice(choices: OrganizationListQuery::ORDERS)]
        #[OA\Property(enum: OrganizationListQuery::ORDERS, description: OrganizationListQuery::ORDERS_DESCRIPTION)]
        public string $order = 'newest',
        #[OA\Property(description: OrganizationListQuery::WITHOUT_NEXT_STEP_DESCRIPTION)]
        public bool $withoutNextStep = false,
        #[Assert\Regex(pattern: OrganizationListQuery::STATUSES_PATTERN, message: OrganizationListQuery::STATUSES_MESSAGE)]
        #[OA\Property(description: OrganizationListQuery::STATUSES_DESCRIPTION, example: 'neverContacted,contacted')]
        public string $status = '',
        #[Assert\Regex(pattern: OrganizationListQuery::TEMPERATURES_PATTERN, message: OrganizationListQuery::TEMPERATURES_MESSAGE)]
        #[OA\Property(description: OrganizationListQuery::TEMPERATURES_DESCRIPTION, example: 'cold,none')]
        public string $temperature = '',
    ) {
    }

    /**
     * @return list<string> the tags' names, without their mark
     */
    public function chosen(): array
    {
        return explode(self::SEPARATOR, $this->tags);
    }

    /**
     * @return list<string> none keeps every status
     */
    public function statuses(): array
    {
        return OrganizationListQuery::listed($this->status);
    }

    /**
     * @return list<string> none keeps every temperature
     */
    public function temperatures(): array
    {
        return OrganizationListQuery::listed($this->temperature);
    }
}
