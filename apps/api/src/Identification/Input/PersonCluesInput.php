<?php

declare(strict_types=1);

namespace App\Identification\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\PersonalData\Application\Identification\IdentifyPersonsAndOrganizations\PersonAtOrganization;
use Prospecter\Core\PersonalData\Application\Identification\PersonClues;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A person as the member or the AI sees them. Each clue is optional.
 */
final readonly class PersonCluesInput
{
    /**
     * @param list<string> $links
     * @param list<string> $emails
     * @param list<string> $phoneNumbers
     */
    public function __construct(
        #[Assert\Length(max: 255)]
        public ?string $firstName = null,
        #[Assert\Length(max: 255)]
        public ?string $lastName = null,
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 255)])]
        #[OA\Property(description: 'The addresses of their pages on any tool: LinkedIn, Malt, Welcome to the Jungle or any other site.', items: new OA\Items(type: 'string'))]
        public array $links = [],
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 255)])]
        #[OA\Property(items: new OA\Items(type: 'string'))]
        public array $emails = [],
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 255)])]
        #[OA\Property(description: 'Their numbers, in the international format (+33 6 12 34 56 78) or the French national format. Only a mobile number identifies them.', items: new OA\Items(type: 'string'))]
        public array $phoneNumbers = [],
        #[Assert\PositiveOrZero]
        #[OA\Property(description: 'The position in `organizations` of the organization they work for, starting at 0. Namesakes in that organization come first among the candidates.')]
        public ?int $organization = null,
    ) {
    }

    public function atTheirOrganization(): PersonAtOrganization
    {
        return new PersonAtOrganization(new PersonClues(
            firstName: $this->firstName,
            lastName: $this->lastName,
            links: $this->links,
            emails: $this->emails,
            phoneNumbers: $this->phoneNumbers,
        ), $this->organization);
    }
}
