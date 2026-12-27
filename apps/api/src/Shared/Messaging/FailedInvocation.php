<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Typed;

/**
 * Lambda and the worker write Lambda's failure envelope, whose `requestPayload` is the invocation. A rule of the
 * bus that could not deliver writes the input its target made of the event, with the rule and the error in the
 * message's attributes.
 */
final readonly class FailedInvocation
{
    private const string RULE = 'RULE_ARN';
    private const string ERROR_CODE = 'ERROR_CODE';
    private const string ERROR_MESSAGE = 'ERROR_MESSAGE';

    /**
     * @param array<string, mixed>|null $invocation
     */
    public function __construct(public string $id, public string $receipt, public ?array $invocation, public string $reason)
    {
    }

    public static function of(mixed $message): self
    {
        $message = Typed::document($message);
        $body = json_decode(Typed::string($message['Body'] ?? null), true);
        $body = is_array($body) ? $body : [];
        $attributes = self::attributesOf($message);
        $rule = $attributes[self::RULE] ?? null;

        return new self(
            Typed::string($message['MessageId'] ?? null),
            Typed::string($message['ReceiptHandle'] ?? null),
            null === $rule ? self::invocationIn($body) : Typed::document($body),
            null === $rule ? self::reasonIn($body) : self::ruleErrorIn($attributes),
        );
    }

    /**
     * @param array<mixed> $body
     *
     * @return array<string, mixed>|null
     */
    private static function invocationIn(array $body): ?array
    {
        return is_array($body['requestPayload'] ?? null) ? Typed::document($body['requestPayload']) : null;
    }

    /**
     * @param array<mixed> $body
     */
    private static function reasonIn(array $body): string
    {
        $response = is_array($body['responsePayload'] ?? null) ? $body['responsePayload'] : [];
        $context = is_array($body['requestContext'] ?? null) ? $body['requestContext'] : [];
        $reason = $response['errorMessage'] ?? $context['condition'] ?? 'unknown';

        return is_scalar($reason) ? (string) $reason : 'unknown';
    }

    /**
     * @param array<string, string> $attributes
     */
    private static function ruleErrorIn(array $attributes): string
    {
        return sprintf('%s: %s', $attributes[self::ERROR_CODE] ?? 'unknown', $attributes[self::ERROR_MESSAGE] ?? 'no message');
    }

    /**
     * @param array<string, mixed> $message
     *
     * @return array<string, string> each attribute's string value
     */
    private static function attributesOf(array $message): array
    {
        $attributes = [];
        foreach (Typed::array($message['MessageAttributes'] ?? []) as $name => $attribute) {
            $value = is_array($attribute) ? ($attribute['StringValue'] ?? null) : null;
            if (is_string($value)) {
                $attributes[(string) $name] = $value;
            }
        }

        return $attributes;
    }
}
