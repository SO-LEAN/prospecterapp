<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Resource\SignedUpOrganizationResource;
use App\Accounts\Resource\SignUpReviewLinksResource;
use App\Accounts\Resource\SignUpReviewResource;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use App\SignIn\SignUps;
use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\Accounts\Application\SignUp\ViewASignUp\ViewASignUpOutput;

/**
 * Presents a sign-up as the super administrator reviews it, with the email that Cognito keeps (ADR 0262). The presenter
 * is an object of the call (ADR 0085).
 */
final class SignUpReviewPresenter implements ViewASignUpOutput
{
    public private(set) SignUpReviewResource $resource;

    public function __construct(private readonly Links $routes, private readonly SignUps $signUps)
    {
    }

    public function present(ListedSignUp $signUp): void
    {
        $this->resource = $this->resourceOf($signUp);
    }

    public function resourceOf(ListedSignUp $signUp): SignUpReviewResource
    {
        return new SignUpReviewResource(
            $signUp->id,
            new SignedUpOrganizationResource($signUp->organizationCorporateName, $signUp->organizationForm),
            $this->signUps->emailOf($signUp->id),
            $signUp->status,
            $signUp->attempts,
            $signUp->createdAt->format(\DateTimeInterface::ATOM),
            $signUp->modifiedAt->format(\DateTimeInterface::ATOM),
            new SignUpReviewLinksResource(
                $this->routes->to('api_sign_ups_show', ['id' => $signUp->id]),
                accept: $this->linkOf('Accept', 'api_sign_ups_accept', $signUp),
                attach: $this->linkOf('Attach', 'api_sign_ups_attach', $signUp),
                refuse: $this->linkOf('Refuse', 'api_sign_ups_refuse', $signUp),
                freeze: $this->linkOf('Freeze', 'api_sign_ups_freeze', $signUp),
            ),
        );
    }

    /**
     * The link to an intent's route, when the core offers the intent.
     */
    private function linkOf(string $intent, string $route, ListedSignUp $signUp): ?LinkResource
    {
        return in_array($intent, $signUp->possibleIntents, true) ? $this->routes->to($route, ['id' => $signUp->id]) : null;
    }
}
