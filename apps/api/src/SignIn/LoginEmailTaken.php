<?php

declare(strict_types=1);

namespace App\SignIn;

final class LoginEmailTaken extends \DomainException
{
    public function __construct()
    {
        parent::__construct('This e-mail address is already in use');
    }
}
