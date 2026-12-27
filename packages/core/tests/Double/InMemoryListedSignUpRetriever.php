<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Port\ListedSignUpRetriever;
use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpIntent;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\Accounts\Domain\Rule\SignUpPossibilities;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;

/**
 * Reads the sign-ups that the in-memory repository saved, as the adapter reads the list the aggregate names, the
 * oldest first. The cursor is the last sign-up's id.
 */
final readonly class InMemoryListedSignUpRetriever implements ListedSignUpRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function sliceIn(SignUpList $list, ?string $after, int $max): SignUpPage
    {
        $listed = array_values(array_filter($this->database->signUps(), static fn (SignUp $signUp): bool => $list === $signUp->listedIn()));
        $start = null === $after ? 0 : 1 + (int) array_search($after, array_map(static fn (SignUp $signUp): string => $signUp->id()->value, $listed), true);
        $slice = array_slice($listed, $start, $max + 1);
        $page = array_map(self::listed(...), array_slice($slice, 0, $max));

        return new SignUpPage($page, count($slice) > $max ? array_last($page)?->id : null);
    }

    public function of(SignUpId $id): ListedSignUp
    {
        return self::listed($this->database->signUp($id->value) ?? throw UnknownSignUp::identifiedBy($id));
    }

    public function countWith(SignUpStatus $status): int
    {
        return count(array_filter($this->database->signUps(), static fn (SignUp $signUp): bool => $status === StateOf::the($signUp)->object('status', SignUpStatus::class)));
    }

    private static function listed(SignUp $signUp): ListedSignUp
    {
        $state = StateOf::the($signUp);
        $legalIdentity = $state->object('legalIdentity', LegalIdentity::class);
        $status = $state->object('status', SignUpStatus::class);
        $attempts = $state->value('attempts');

        return new ListedSignUp(
            $signUp->id()->value,
            $legalIdentity->corporateName,
            $legalIdentity->form,
            $status->value,
            is_int($attempts) ? $attempts : throw new \UnexpectedValueException('A sign-up counts its attempts'),
            array_map(static fn (SignUpIntent $intent): string => $intent->name, SignUpPossibilities::given($status)),
            $state->object('createdAt', \DateTimeImmutable::class),
            $state->object('modifiedAt', \DateTimeImmutable::class),
        );
    }
}
