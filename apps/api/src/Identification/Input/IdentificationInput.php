<?php

declare(strict_types=1);

namespace App\Identification\Input;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The persons and the organizations to identify, each list in the order the answer follows.
 */
final readonly class IdentificationInput
{
    /**
     * The most persons, and the most organizations, that one call identifies.
     */
    public const int AT_MOST = 100;

    /**
     * @param list<PersonCluesInput>       $persons
     * @param list<OrganizationCluesInput> $organizations
     */
    public function __construct(
        #[Assert\Count(max: self::AT_MOST)]
        #[Assert\Valid]
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: PersonCluesInput::class)))]
        public array $persons = [],
        #[Assert\Count(max: self::AT_MOST)]
        #[Assert\Valid]
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: OrganizationCluesInput::class)))]
        public array $organizations = [],
    ) {
    }

    /**
     * @return list<OrganizationClues>
     */
    public function organizationClues(): array
    {
        return array_map(static fn (OrganizationCluesInput $organization): OrganizationClues => $organization->clues(), $this->organizations);
    }
}
