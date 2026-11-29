<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

/** A variable of a campaign's message, replaced by what is known of each contact. */
enum MessageVariable: string
{
    case Title = 'title';
    case FirstName = 'firstName';
    case LastName = 'lastName';
    case Organization = 'organization';
    case JobTitle = 'jobTitle';

    /** How the member writes it in the message. */
    #[\NoDiscard]
    public function placeholder(): string
    {
        return sprintf('{%s}', $this->value);
    }
}
