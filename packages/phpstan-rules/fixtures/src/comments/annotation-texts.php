<?php

declare(strict_types=1);

final class InactivePeriodRemoval
{
    /**
     * @param string $id the inactive period's id,
     *                   as the booking page lists it
     */
    public function remove(string $id): void
    {
    }

    /**
     * @param string $id the inactive period's id
     *
     * Removes the period.
     */
    public function forget(string $id): void
    {
    }
}
