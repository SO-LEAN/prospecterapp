<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

interface Campaigners
{
    /**
     * @throws UnknownMember
     */
    public function accountOf(MemberId $member): AccountId;

    /**
     * The language the member writes their messages in.
     *
     * @throws UnknownMember
     */
    public function languageOf(MemberId $member): Language;
}
