<?php

declare(strict_types=1);

namespace App\Me\Input;

use App\Me\TeamRoles;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class MemberInvitationInput
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 255)]
        #[OA\Property(description: 'The email the member signs in with, unique on the platform', example: 'camille@example.com')]
        public string $email = '',
        #[Assert\All([new Assert\Choice(choices: TeamRoles::NAMES)])]
        #[OA\Property(description: 'The roles the member works with', type: 'array', items: new OA\Items(type: 'string', enum: TeamRoles::NAMES), example: ['prospector'])]
        public array $roles = [],
    ) {
    }

    /**
     * @return list<string> the roles, as the core names them
     */
    public function coreRoles(): array
    {
        return array_map(TeamRoles::coreRoleOf(...), $this->roles);
    }
}
