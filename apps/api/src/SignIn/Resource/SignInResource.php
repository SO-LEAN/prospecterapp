<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * What I sign in with, and how I change it. In a member's place, the super administrator also recovers it: a new
 * password, the authenticator app turned off, every session ended (ADR 0232, 0262).
 */
final readonly class SignInResource
{
    public function __construct(
        public string $loginEmail,
        public bool $authenticatorAppIsOn,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public SignInLinksResource $links,
    ) {
    }
}
