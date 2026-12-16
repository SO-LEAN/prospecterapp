<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;

/**
 * Reads the sign-ups as a super administrator sees them, without restoring them (ADR 0088). Each one stands in the
 * list its aggregate names.
 */
interface ListedSignUpRetriever
{
    /**
     * The list's sign-ups, the oldest first, after the given cursor.
     */
    public function sliceIn(SignUpList $list, ?string $after, int $max): SignUpPage;

    /**
     * @throws UnknownSignUp
     */
    public function of(SignUpId $id): ListedSignUp;

    /**
     * How many sign-ups stand in this status.
     */
    public function countWith(SignUpStatus $status): int;
}
