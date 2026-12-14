<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewASignUp;

/**
 * A super administrator views one sign-up, as the lists show it.
 */
final readonly class ViewASignUp
{
    public function __construct(
        public string $id,
    ) {
    }
}
