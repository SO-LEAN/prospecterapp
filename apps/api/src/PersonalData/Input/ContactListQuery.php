<?php

declare(strict_types=1);

namespace App\PersonalData\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ContactListQuery
{
    public const array ORDERS = ['newest', 'warmest', 'coldest'];
    public const string ORDERS_DESCRIPTION = 'newest: the contacts most recently collected first; warmest: the warmest first, those without a conversation last; coldest: those without a conversation first, then the coldest. On a tie, the newest first';
    public const string TEMPERATURES_PATTERN = '/^((hot|warm|mild|cool|cold|none)(,|$))*$/';
    public const string TEMPERATURES_MESSAGE = 'Give temperatures among hot, warm, mild, cool, cold and none, separated by commas.';
    public const string TEMPERATURES_DESCRIPTION = 'Only the contacts with one of these temperatures, separated by commas: hot, warm, mild, cool, cold, none';
    private const string SEPARATOR = ',';

    public function __construct(
        #[Assert\Length(max: 100)]
        public string $q = '',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
        #[OA\Property(description: 'Leaves out the contacts that wait for a colleague to attach them. Only that colleague deals with them until then (ADR 0146)')]
        public bool $withoutOthersContacts = false,
        #[Assert\Choice(choices: self::ORDERS)]
        #[OA\Property(enum: self::ORDERS, description: self::ORDERS_DESCRIPTION)]
        public string $order = 'newest',
        #[Assert\Regex(pattern: self::TEMPERATURES_PATTERN, message: self::TEMPERATURES_MESSAGE)]
        #[OA\Property(description: self::TEMPERATURES_DESCRIPTION, example: 'cold,none')]
        public string $temperature = '',
    ) {
    }

    /**
     * @return list<string> none keeps every temperature
     */
    public function temperatures(): array
    {
        return '' === $this->temperature ? [] : explode(self::SEPARATOR, $this->temperature);
    }
}
