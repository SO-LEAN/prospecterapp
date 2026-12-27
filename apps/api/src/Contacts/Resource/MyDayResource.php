<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

final readonly class MyDayResource
{
    /**
     * @param list<DayExchangeResource> $today still planned, the soonest first
     * @param list<DayExchangeResource> $next  the next five after today, the soonest first
     */
    public function __construct(
        public array $today,
        public array $next,
        public int $upcoming,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public MyDayLinksResource $links,
    ) {
    }
}
