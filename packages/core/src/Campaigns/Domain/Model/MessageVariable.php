<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

enum MessageVariable: string
{
    case Title = 'title';
    case FirstName = 'firstName';
    case LastName = 'lastName';
    case Organization = 'organization';
    case JobTitle = 'jobTitle';

    #[\NoDiscard]
    public function placeholder(): string
    {
        return sprintf('{%s}', $this->value);
    }
}
