<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Repository;

use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;

interface SignUpRepository
{
    /**
     * @throws UnknownSignUp
     */
    public function get(SignUpId $id): SignUp;

    public function save(SignUp $signUp): void;
}
