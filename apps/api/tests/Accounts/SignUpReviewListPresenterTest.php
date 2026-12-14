<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use App\Accounts\SignUpReviewListPresenter;
use App\Accounts\SignUpReviewPresenter;
use App\Shared\Links;
use App\SignIn\SignUps;
use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;
use Tests\App\Base\ApiTestCase;

/**
 * A slice of sign-ups links to the next one while the list goes on. A slice holds fifty sign-ups, too many for an API
 * test to sign up.
 */
class SignUpReviewListPresenterTest extends ApiTestCase
{
    private const string AFTER = '019b0000-0000-7000-8000-000000000567';

    public function testASliceFollowedByAnotherLinksToIt(): void
    {
        $presenter = $this->presenterOf('refused');

        $presenter->present(new SignUpPage([], self::AFTER));

        $next = $presenter->resource->links->next;
        $this->assertNotNull($next);
        $this->assertStringEndsWith('/api/sign-ups?list=refused&after='.self::AFTER, $next->href);
        $this->assertSame('GET', $next->method);
    }

    public function testTheLastSliceLinksToNoOther(): void
    {
        $presenter = $this->presenterOf('refused');

        $presenter->present(new SignUpPage([], null));

        $this->assertNull($presenter->resource->links->next);
    }

    private function presenterOf(string $list): SignUpReviewListPresenter
    {
        $links = self::service(Links::class);

        return new SignUpReviewListPresenter($links, new SignUpReviewPresenter($links, self::service(SignUps::class)), $list);
    }
}
