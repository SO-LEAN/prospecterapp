<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;

interface ListedSignUpRetriever
{
    /** The oldest first. */
    public function sliceIn(SignUpList $list, ?string $after, int $max): SignUpPage;

    /**
     * @throws UnknownSignUp
     */
    public function of(SignUpId $id): ListedSignUp;

    public function countWith(SignUpStatus $status): int;
}
