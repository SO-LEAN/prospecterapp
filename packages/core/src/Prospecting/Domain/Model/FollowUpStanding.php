<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

interface FollowUpStanding
{
    public function organization(): OrganizationId;

    public function missedCallAt(): ?\DateTimeImmutable;

    public function hasNextStepAsOf(\DateTimeImmutable $asOf): bool;

    /** On the reader's clock. */
    public function quietDaysAsOf(\DateTimeImmutable $asOf): ?int;
}
