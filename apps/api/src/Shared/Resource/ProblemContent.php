<?php

declare(strict_types=1);

namespace App\Shared\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

/**
 * An error response's body as the API serves it: problem details in `application/problem+json` (RFC 9457).
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class ProblemContent extends OA\MediaType
{
    public function __construct()
    {
        parent::__construct(
            mediaType: 'application/problem+json',
            // @phpstan-ignore prospecter.dependencyBuiltInConstructor, prospecter.dependencyBuiltInConstructor (once per new: an attribute's description of the contract, not a dependency)
            schema: new OA\Schema(ref: new Model(type: ProblemResource::class)),
        );
    }
}
