<?php

declare(strict_types=1);

namespace App\Me\Input;

use App\Me\TeamRoles;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class MemberRolesInput
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[Assert\All([new Assert\Choice(choices: TeamRoles::NAMES)])]
        #[OA\Property(description: 'The roles the member works with from now on', type: 'array', items: new OA\Items(type: 'string', enum: TeamRoles::NAMES), example: ['prospector', 'personalData'])]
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
