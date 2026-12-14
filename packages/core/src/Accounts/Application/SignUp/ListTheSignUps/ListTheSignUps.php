<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ListTheSignUps;

/**
 * A super administrator lists the sign-ups to validate, frozen ones included, or the refused ones.
 */
final readonly class ListTheSignUps
{
    /**
     * @param string $list a `SignUpList` value: toValidate, refused
     */
    public function __construct(
        public string $list,
        public ?string $after,
        public int $max,
    ) {
    }
}
