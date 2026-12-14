<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Resource\SignUpReviewListLinksResource;
use App\Accounts\Resource\SignUpReviewListResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\SignUp\ListTheSignUps\ListTheSignUpsOutput;
use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;

/**
 * Presents a slice of one list of sign-ups, each one as the super administrator reviews it, and the link to the next
 * slice. The presenter is an object of the call (ADR 0085).
 */
final class SignUpReviewListPresenter implements ListTheSignUpsOutput
{
    public private(set) SignUpReviewListResource $resource;

    public function __construct(
        private readonly Links $routes,
        private readonly SignUpReviewPresenter $signUpPresenter,
        private readonly string $list,
    ) {
    }

    public function present(SignUpPage $page): void
    {
        $this->resource = new SignUpReviewListResource(
            array_map($this->signUpPresenter->resourceOf(...), $page->signUps),
            new SignUpReviewListLinksResource(
                $this->routes->to('api_sign_ups_list', ['list' => $this->list]),
                null === $page->next ? null : $this->routes->to('api_sign_ups_list', ['list' => $this->list, 'after' => $page->next]),
            ),
        );
    }
}
