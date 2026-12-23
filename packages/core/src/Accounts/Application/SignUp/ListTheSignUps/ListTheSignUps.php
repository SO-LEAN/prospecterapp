<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ListTheSignUps;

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
