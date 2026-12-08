<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;

final readonly class InMemorySignUpRepository implements SignUpRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function get(SignUpId $id): SignUp
    {
        return $this->database->signUp($id->value) ?? throw UnknownSignUp::identifiedBy($id);
    }

    public function save(SignUp $signUp): void
    {
        $this->database->storeSignUp($signUp);
    }
}
