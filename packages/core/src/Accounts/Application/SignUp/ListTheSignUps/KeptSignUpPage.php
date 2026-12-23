<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ListTheSignUps;

use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;

final class KeptSignUpPage implements ListTheSignUpsOutput
{
    public private(set) SignUpPage $page;

    public function present(SignUpPage $page): void
    {
        $this->page = $page;
    }
}
