<?php

declare(strict_types=1);

namespace App\ToDos\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

final readonly class ToDoListResource
{
    /**
     * @param list<ToDoResource> $toDos those to do first, the soonest due first and, on a day, one without an hour first; then those done, the last done first
     */
    public function __construct(
        public array $toDos,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public ToDoListLinksResource $links,
    ) {
    }
}
