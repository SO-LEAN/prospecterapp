<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * A service the API needs, on AWS or outside, refuses or fails. The member cannot complete the action for now, whatever
 * they asked. The exception carries a reason, and the client words it (ADR 0073).
 */
final class ServiceUnavailable extends \RuntimeException
{
    private const string SECRETS = 'secretsUnavailable';
    private const string GOOGLE = 'googleUnreachable';
    private const string DIRECTORY = 'directoryUnreachable';
    private const string PRIVATE_FILES = 'privateFilesUnavailable';
    private const string SCHOOL_CALENDAR = 'schoolCalendarUnreachable';

    private function __construct(string $message, public readonly string $reason, \Throwable $cause)
    {
        parent::__construct($message, previous: $cause);
    }

    public static function secrets(\Throwable $cause): self
    {
        return new self('The secrets of the accounts cannot be kept nor read for now', self::SECRETS, $cause);
    }

    public static function google(\Throwable $cause): self
    {
        return new self('Google does not answer for now', self::GOOGLE, $cause);
    }

    public static function directory(\Throwable $cause): self
    {
        return new self('The directory of the companies does not answer for now', self::DIRECTORY, $cause);
    }

    public static function privateFiles(\Throwable $cause): self
    {
        return new self('The private files cannot be kept for now', self::PRIVATE_FILES, $cause);
    }

    public static function schoolCalendar(\Throwable $cause): self
    {
        return new self('The National Education\'s school calendar does not answer for now', self::SCHOOL_CALENDAR, $cause);
    }
}
