<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Port\MySignUpRetriever;
use Prospecter\Core\Accounts\Application\SignUp\MySignUp;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;

/**
 * Reads the sign-ups that the in-memory repository saved, as the adapter reads the sign-up's item.
 */
final readonly class InMemoryMySignUpRetriever implements MySignUpRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(SignUpId $id): MySignUp
    {
        $signUp = StateOf::the($this->database->signUp($id->value) ?? throw UnknownSignUp::identifiedBy($id));
        $legalIdentity = $signUp->object('legalIdentity', LegalIdentity::class);

        return new MySignUp($id->value, $legalIdentity->corporateName, $legalIdentity->form, $signUp->object('status', SignUpStatus::class)->value);
    }
}
