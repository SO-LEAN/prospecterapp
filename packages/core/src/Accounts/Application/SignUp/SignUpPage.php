<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp;

final readonly class SignUpPage
{
    /**
     * @param list<ListedSignUp> $signUps
     * @param string|null        $next    the next slice's cursor, null when this one is the last
     */
    public function __construct(
        public array $signUps,
        public ?string $next,
    ) {
    }
}
