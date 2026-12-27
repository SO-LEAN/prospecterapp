<?php

declare(strict_types=1);

namespace App\Identification\Resource;

final readonly class RecordedResource
{
    public const string CREATED = 'created';
    public const string KNOWN = 'known';
    public const string NEW = 'new';
    public const string TO_CONFIRM = 'toConfirm';

    /**
     * @param list<CandidateResource> $candidates
     * @param list<string>            $completed  the names of the filled fields
     * @param list<string>            $differing  the names of the fields given with a value other than the logged one
     */
    public function __construct(
        public string $status,
        public ?string $id = null,
        public array $candidates = [],
        public array $completed = [],
        public array $differing = [],
    ) {
    }
}
