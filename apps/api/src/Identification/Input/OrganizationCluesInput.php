<?php

declare(strict_types=1);

namespace App\Identification\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * An organization as the member or the AI sees it. Each clue is optional.
 */
final readonly class OrganizationCluesInput
{
    /**
     * @param list<string> $links
     * @param list<string> $emails
     */
    public function __construct(
        #[Assert\Length(max: 255)]
        public ?string $name = null,
        #[Assert\Length(max: 255)]
        public ?string $siret = null,
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 255)])]
        #[OA\Property(description: 'The addresses of its pages on any tool: LinkedIn, Welcome to the Jungle or any other site.', items: new OA\Items(type: 'string'))]
        public array $links = [],
        #[Assert\Length(max: 255)]
        public ?string $website = null,
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 255)])]
        #[OA\Property(description: 'Its addresses, or the addresses of people working there. The domain of an address designates the organization with that website, unless it is a public mailbox provider.', items: new OA\Items(type: 'string'))]
        public array $emails = [],
        #[Assert\Length(max: 255)]
        #[OA\Property(description: 'Its city. Organizations with a similar name in that city come first among the candidates.')]
        public ?string $city = null,
    ) {
    }

    public function clues(): OrganizationClues
    {
        return new OrganizationClues(
            name: $this->name,
            siret: $this->siret,
            links: $this->links,
            website: $this->website,
            emails: $this->emails,
            city: $this->city,
        );
    }
}
