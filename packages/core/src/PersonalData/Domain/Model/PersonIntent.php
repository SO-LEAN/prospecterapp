<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

enum PersonIntent
{
    case Rename;
    case ChangeJobTitle;
    case ChangeTitle;
    case ChangeContactDetails;
    case ChangePicture;
    case Forget;
    case DismissPossibleDuplicate;
    case Complete;

    public function concernsAContactOnly(): bool
    {
        return in_array($this, [self::ChangeTitle, self::Forget, self::DismissPossibleDuplicate, self::Complete], true);
    }
}
