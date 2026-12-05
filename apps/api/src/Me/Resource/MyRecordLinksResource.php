<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\TemplatedLinkResource;

/**
 * The templates of the records my roles let me read. My account's composition copies them into
 * `AccountLinksResource` (ADR 0251).
 */
final readonly class MyRecordLinksResource
{
    public function __construct(
        public ?TemplatedLinkResource $organization = null,
        public ?TemplatedLinkResource $contact = null,
        public ?TemplatedLinkResource $campaign = null,
    ) {
    }
}
