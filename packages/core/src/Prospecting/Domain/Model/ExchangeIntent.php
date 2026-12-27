<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum ExchangeIntent
{
    case CorrectExchange;
    case CorrectText;
    case CorrectVenue;
    case Redact;
    case EraseExchange;
    case AttachFile;
    case RemoveAttachment;
    case MarkExchangeDone;
    case MarkExchangeMissed;
    case MoveExchange;
    case MoveExchangeBack;
    case CancelExchange;
}
