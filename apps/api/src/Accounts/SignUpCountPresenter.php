<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Resource\SignUpCountLinksResource;
use App\Accounts\Resource\SignUpCountResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\SignUp\CountTheSignUpsAwaitingValidation\CountTheSignUpsAwaitingValidationOutput;

final class SignUpCountPresenter implements CountTheSignUpsAwaitingValidationOutput
{
    public private(set) SignUpCountResource $resource;

    public function __construct(private readonly Links $routes)
    {
    }

    public function present(int $count): void
    {
        $this->resource = new SignUpCountResource($count, new SignUpCountLinksResource($this->routes->to('api_sign_ups_awaiting_validation')));
    }
}
