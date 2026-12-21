<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * Where an account stands with one of its organizations, as `ToFollowUp` reads it at a moment.
 */
interface FollowUpStanding
{
    public function organization(): OrganizationId;

    /**
     * When the oldest call marked missed since the last exchange done was planned. None without one.
     */
    public function missedCallAt(): ?\DateTimeImmutable;

    /**
     * A next step is an exchange still to come or a to-do still open.
     */
    public function hasNextStepAsOf(\DateTimeImmutable $asOf): bool;

    /**
     * The days since its last exchange held, on the reader's clock. None without one.
     */
    public function quietDaysAsOf(\DateTimeImmutable $asOf): ?int;
}
