<?php

declare(strict_types=1);

namespace App\Accounts\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The account a sign-up is attached to, and the roles the person works with there.
 */
final readonly class SignUpAttachmentInput
{
    /** The roles a member works with, by their names in the API, and their codes in the core. */
    public const array ROLES = [
        'prospector' => 'ROLE_PROSPECTOR',
        'personalData' => 'ROLE_PERSONAL_DATA',
        'administrator' => 'ROLE_ADMIN',
    ];

    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $account = '',
        #[Assert\All([new Assert\Choice(choices: ['prospector', 'personalData', 'administrator'])])]
        #[OA\Property(description: 'What the person works with, besides signing in', type: 'array', items: new OA\Items(type: 'string', enum: ['prospector', 'personalData', 'administrator']))]
        public array $roles = [],
    ) {
    }

    /**
     * @return list<string> the roles' codes in the core
     */
    public function roleCodes(): array
    {
        return array_map(static fn (string $role): string => self::ROLES[$role], $this->roles);
    }
}
