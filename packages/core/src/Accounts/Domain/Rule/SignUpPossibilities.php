<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\SignUpIntent;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;

/**
 * The intents a sign-up offers, given where it stands.
 */
final class SignUpPossibilities
{
    /**
     * @return list<SignUpIntent>
     */
    #[\NoDiscard]
    public static function given(SignUpStatus $status): array
    {
        return match ($status) {
            SignUpStatus::AwaitingValidation => [SignUpIntent::Accept, SignUpIntent::Attach, SignUpIntent::Refuse, SignUpIntent::Freeze],
            SignUpStatus::Frozen => [SignUpIntent::Accept, SignUpIntent::Attach, SignUpIntent::Refuse],
            SignUpStatus::Refused => [SignUpIntent::SignUpAgain],
            SignUpStatus::AwaitingConfirmation, SignUpStatus::Accepted => [],
        };
    }
}
