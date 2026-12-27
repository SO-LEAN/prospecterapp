<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrganizationListQuery
{
    public const array ORDERS = ['newest', 'lastExchangeAscending', 'lastExchangeDescending', 'warmest', 'coldest'];
    public const string ORDERS_DESCRIPTION = 'newest: the organizations most recently prospected first; lastExchangeAscending: the oldest last exchange first, those without one before; lastExchangeDescending: the latest last exchange first, those without one after; warmest: the warmest first, those without a conversation after; coldest: those without a conversation first, then the coldest';
    public const string WITHOUT_NEXT_STEP_DESCRIPTION = 'Only the organizations with neither an exchange to come nor an open to-do';
    public const string STATUSES_PATTERN = '/^((neverContacted|contacted|inConversation|client)(,|$))*$/';
    public const string STATUSES_MESSAGE = 'Give prospecting statuses among neverContacted, contacted, inConversation and client, separated by commas.';
    public const string TEMPERATURES_PATTERN = '/^((hot|warm|mild|cool|cold|none)(,|$))*$/';
    public const string TEMPERATURES_MESSAGE = 'Give temperatures among hot, warm, mild, cool, cold and none, separated by commas.';
    public const string STATUSES_DESCRIPTION = 'Only the organizations with one of these prospecting statuses, separated by commas: neverContacted, contacted, inConversation, client';
    public const string TEMPERATURES_DESCRIPTION = 'Only the organizations with one of these temperatures, separated by commas: hot, warm, mild, cool, cold, none';
    private const string SEPARATOR = ',';

    public function __construct(
        #[Assert\Length(max: 100)]
        public string $q = '',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
        #[Assert\Choice(choices: self::ORDERS)]
        #[OA\Property(enum: self::ORDERS, description: self::ORDERS_DESCRIPTION)]
        public string $order = 'newest',
        #[OA\Property(description: self::WITHOUT_NEXT_STEP_DESCRIPTION)]
        public bool $withoutNextStep = false,
        #[Assert\Regex(pattern: self::STATUSES_PATTERN, message: self::STATUSES_MESSAGE)]
        #[OA\Property(description: self::STATUSES_DESCRIPTION, example: 'neverContacted,contacted')]
        public string $status = '',
        #[Assert\Regex(pattern: self::TEMPERATURES_PATTERN, message: self::TEMPERATURES_MESSAGE)]
        #[OA\Property(description: self::TEMPERATURES_DESCRIPTION, example: 'cold,none')]
        public string $temperature = '',
    ) {
    }

    /**
     * @return list<string> none keeps every status
     */
    public function statuses(): array
    {
        return self::listed($this->status);
    }

    /**
     * @return list<string> none keeps every temperature
     */
    public function temperatures(): array
    {
        return self::listed($this->temperature);
    }

    /**
     * @return list<string> the values separated by commas, none for an empty filter
     */
    public static function listed(string $filter): array
    {
        return '' === $filter ? [] : explode(self::SEPARATOR, $filter);
    }
}
