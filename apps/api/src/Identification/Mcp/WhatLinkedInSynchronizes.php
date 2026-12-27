<?php

declare(strict_types=1);

namespace App\Identification\Mcp;

enum WhatLinkedInSynchronizes: string
{
    case Contacts = 'contacts';
    case Messages = 'messages';
}
