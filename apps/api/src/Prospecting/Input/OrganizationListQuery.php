<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrganizationListQuery
{
    public const array ORDERS = ['newest', 'lastExchangeAscending', 'lastExchangeDescending', 'warmest', 'coldest'];
    public const string STATUSES_DESCRIPTION = 'Only the organizations with one of these prospecting statuses, separated by commas: neverContacted, contacted, inConversation, client';
    public const string TEMPERATURES_DESCRIPTION = 'Only the organizations with one of these temperatures, separated by commas: hot, warm, mild, cool, cold, none';
    private const string SEPARATOR = ',';

    public function __construct(
        #[Assert\Length(max: 100)]
        public string $q = '',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
        #[Assert\Choice(choices: self::ORDERS)]
        #[OA\Property(enum: self::ORDERS, description: 'newest: the organizations most recently prospected first; lastExchangeAscending: the oldest last exchange first, those without one before; lastExchangeDescending: the latest last exchange first, those without one after; warmest: the warmest first, those without an exchange held after; coldest: those without an exchange held first, then the coldest')]
        public string $order = 'newest',
        #[OA\Property(description: 'Only the organizations with neither an exchange to come nor an open to-do')]
        public bool $withoutNextStep = false,
        #[Assert\Regex(pattern: '/^((neverContacted|contacted|inConversation|client)(,|$))*$/', message: 'Give prospecting statuses among neverContacted, contacted, inConversation and client, separated by commas.')]
        #[OA\Property(description: self::STATUSES_DESCRIPTION, example: 'neverContacted,contacted')]
        public string $status = '',
        #[Assert\Regex(pattern: '/^((hot|warm|mild|cool|cold|none)(,|$))*$/', message: 'Give temperatures among hot, warm, mild, cool, cold and none, separated by commas.')]
        #[OA\Property(description: self::TEMPERATURES_DESCRIPTION, example: 'cold,none')]
        public string $temperature = '',
    ) {
    }

    /**
     * @return list<string> none keeps every status
     */
    public function statuses(): array
    {
        return '' === $this->status ? [] : explode(self::SEPARATOR, $this->status);
    }

    /**
     * @return list<string> none keeps every temperature
     */
    public function temperatures(): array
    {
        return '' === $this->temperature ? [] : explode(self::SEPARATOR, $this->temperature);
    }
}
