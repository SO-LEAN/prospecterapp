<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrganizationListQuery
{
    public const array ORDERS = ['newest', 'lastExchangeAscending', 'lastExchangeDescending'];

    public function __construct(
        #[Assert\Length(max: 100)]
        public string $q = '',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
        #[Assert\Choice(choices: self::ORDERS)]
        #[OA\Property(enum: self::ORDERS, description: 'newest: the organizations most recently prospected first; lastExchangeAscending: the oldest last exchange first, those without one before; lastExchangeDescending: the latest last exchange first, those without one after')]
        public string $order = 'newest',
        #[OA\Property(description: 'Only the organizations with neither an exchange to come nor an open to-do')]
        public bool $withoutNextStep = false,
    ) {
    }
}
