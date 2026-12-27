<?php

declare(strict_types=1);

namespace App\Tags;

enum TagHolder: string
{
    case Organization = 'organization';
    case Contact = 'contact';
}
