<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\Campaigns\Domain\Exception\MessageTooLong;
use Prospecter\Core\Campaigns\Domain\Exception\SubjectOnlyForAnEmail;

/**
 * The message that the member writes once for every contact in a campaign (ADR 0144). It is the text of an e-mail, an
 * SMS or a LinkedIn message, or a call's pitch, 5,000 characters at most. An e-mail also has a subject. Each variable
 * (`MessageVariable`) is replaced by what is known of each contact, or by nothing when nothing is known. An AI running the campaign sends
 * the message as rendered, unless the message is to be adapted to each person.
 */
final readonly class MessageTemplate
{
    public const int MAX = 5000;

    private function __construct(
        public string $text,
        public ?string $subject,
        public MessageMode $mode,
    ) {
    }

    /**
     * @throws MessageTooLong
     * @throws SubjectOnlyForAnEmail
     */
    public static function of(string $text, ?string $subject, Channel $channel, MessageMode $mode = MessageMode::AsIs): self
    {
        $subject = '' === trim($subject ?? '') ? null : trim($subject);

        return match (true) {
            mb_strlen($text) > self::MAX => throw MessageTooLong::longerThan(self::MAX),
            null !== $subject && Channel::Email !== $channel => throw SubjectOnlyForAnEmail::because('Only an e-mail can have a subject', 'subject'),
            default => new self($text, $subject, $mode),
        };
    }

    #[\NoDiscard]
    public function renderedFor(Addressee $addressee): RenderedMessage
    {
        $variables = self::variablesFor($addressee);

        return new RenderedMessage(null === $this->subject ? null : strtr($this->subject, $variables), strtr($this->text, $variables));
    }

    /**
     * @return array<string, string> what each variable's placeholder becomes for the addressee
     */
    private static function variablesFor(Addressee $addressee): array
    {
        $variables = [];
        foreach (MessageVariable::cases() as $variable) {
            $variables[$variable->placeholder()] = self::valueOf($variable, $addressee);
        }

        return $variables;
    }

    private static function valueOf(MessageVariable $variable, Addressee $addressee): string
    {
        return match ($variable) {
            MessageVariable::Title => $addressee->civilityTitle(),
            MessageVariable::FirstName => $addressee->firstName ?? '',
            MessageVariable::LastName => $addressee->lastName ?? '',
            MessageVariable::Organization => $addressee->organization ?? '',
            MessageVariable::JobTitle => $addressee->jobTitle ?? '',
        };
    }
}
