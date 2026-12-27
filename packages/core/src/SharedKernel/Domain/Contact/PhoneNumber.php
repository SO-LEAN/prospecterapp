<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Contact;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * A number has one value however it was typed, so that Prospecter recognizes a call by its number (ADR 0072).
 */
final readonly class PhoneNumber implements \Stringable
{
    private const string DIALED_FROM = 'FR';

    private function __construct(public string $value)
    {
    }

    /**
     * @throws InvalidPhoneNumber
     */
    public static function of(string $number): self
    {
        $numbers = PhoneNumberUtil::getInstance();

        try {
            $parsed = $numbers->parse($number, self::DIALED_FROM);
        } catch (NumberParseException) {
            throw InvalidPhoneNumber::of($number);
        }

        if (!$numbers->isValidNumber($parsed)) {
            throw InvalidPhoneNumber::of($number);
        }

        return new self($numbers->format($parsed, PhoneNumberFormat::E164));
    }

    public static function orNone(?string $number): ?self
    {
        return null === $number || '' === trim($number) ? null : self::of($number);
    }

    /**
     * A number saved before Prospecter checked the numbers may be invalid: it stays as it was typed.
     */
    public function international(): string
    {
        $numbers = PhoneNumberUtil::getInstance();

        try {
            return $numbers->format($numbers->parse($this->value, self::DIALED_FROM), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $this->value;
        }
    }

    /**
     * A number saved before Prospecter checked the numbers is not a mobile. Neither is a `FIXED_LINE_OR_MOBILE`
     * number, whose numbering plan does not tell a mobile from a landline (North America).
     */
    #[\NoDiscard]
    public function isMobile(): bool
    {
        $numbers = PhoneNumberUtil::getInstance();

        try {
            return PhoneNumberType::MOBILE === $numbers->getNumberType($numbers->parse($this->value, self::DIALED_FROM));
        } catch (NumberParseException) {
            return false;
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
