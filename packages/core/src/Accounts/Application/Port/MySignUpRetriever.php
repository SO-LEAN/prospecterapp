<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\SignUp\MySignUp;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;

/**
 * Reads a sign-up without restoring it (ADR 0088).
 */
interface MySignUpRetriever
{
    /**
     * @throws UnknownSignUp
     */
    public function of(SignUpId $id): MySignUp;
}
