<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Tags\Resource\InheritedTagResource;
use OpenApi\Attributes as OA;

/**
 * The tags a listed contact carries, by kind, each list sorted by name (ADR 0141).
 */
final readonly class TagsOfContactResource
{
    /**
     * @param list<string>               $own
     * @param list<InheritedTagResource> $inherited
     * @param list<string>               $automatic
     */
    public function __construct(
        #[OA\Property(description: 'Put on the contact by hand', items: new OA\Items(type: 'string', example: '#DECISION_MAKER'))]
        public array $own,
        #[OA\Property(description: 'Put by hand on the organizations that name the contact, or set by where they are, without the contact\'s own tags')]
        public array $inherited,
        #[OA\Property(description: 'Set from how the contact is reached: #EMAIL, #PHONE, #SMS for a mobile, #LINKEDIN', items: new OA\Items(type: 'string', example: '#EMAIL'))]
        public array $automatic,
        #[OA\Property(description: 'No organization names the contact yet: no campaign keeps them until a member attaches them')]
        public bool $toAttach,
    ) {
    }

    public static function none(): self
    {
        return new self([], [], [], false);
    }
}
