<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Resource\SignUpCountResource;
use App\Accounts\Resource\SignUpReviewListResource;
use App\Accounts\Resource\SignUpReviewResource;
use App\Shared\Links;
use App\SignIn\SignUps;
use Prospecter\Core\Accounts\Application\SignUp\CountTheSignUpsAwaitingValidation\CountTheSignUpsAwaitingValidation;
use Prospecter\Core\Accounts\Application\SignUp\ListTheSignUps\ListTheSignUps;
use Prospecter\Core\Accounts\Application\SignUp\ViewASignUp\ViewASignUp;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the sign-ups as the super administrator reviews them, for the controllers that list, count and view them, and
 * for those that answer a decision with the fresh sign-up.
 */
final readonly class SignUpReviewReader
{
    /** The sign-ups in a slice. */
    private const int SLICE = 50;

    public function __construct(
        #[Target]
        private QueryHandler $listTheSignUps,
        #[Target]
        private QueryHandler $viewASignUp,
        #[Target]
        private QueryHandler $countTheSignUpsAwaitingValidation,
        private Links $links,
        private SignUps $signUps,
    ) {
    }

    public function list(string $list, ?string $after): SignUpReviewListResource
    {
        $presenter = new SignUpReviewListPresenter($this->links, new SignUpReviewPresenter($this->links, $this->signUps), $list);
        $this->listTheSignUps->__invoke(new ListTheSignUps($list, $after, self::SLICE), $presenter);

        return $presenter->resource;
    }

    public function countAwaitingValidation(): SignUpCountResource
    {
        $presenter = new SignUpCountPresenter($this->links);
        $this->countTheSignUpsAwaitingValidation->__invoke(new CountTheSignUpsAwaitingValidation(), $presenter);

        return $presenter->resource;
    }

    public function read(string $id): SignUpReviewResource
    {
        $presenter = new SignUpReviewPresenter($this->links, $this->signUps);
        $this->viewASignUp->__invoke(new ViewASignUp($id), $presenter);

        return $presenter->resource;
    }
}
