<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Typed;

/**
 * A message in the failures queue. It holds the worker's invocation (null when it holds none) and the receipt that
 * deletes the message. Lambda and the worker write the message in Lambda's failure envelope: the invocation is its
 * `requestPayload`. A rule of the bus that could not deliver writes the event as the bus received it, with the rule
 * and the error in the message's attributes: the invocation is what the rule's target would have made of the event.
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

    /**
     * A queue message with its attributes, untyped as SQS gives it.
     */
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
            null === $rule ? self::invocationIn($body) : self::deliveryOf($body, $rule),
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
     * The invocation that the rule's target makes of the event. Each rule is named after its subscription.
     *
     * @param array<mixed> $event
     *
     * @return array<string, mixed>
     */
    private static function deliveryOf(array $event, string $rule): array
    {
        return [
            'subscription' => substr($rule, (int) strrpos($rule, '/') + 1),
            'source' => $event['source'] ?? null,
            'detailType' => $event['detail-type'] ?? null,
            'detail' => $event['detail'] ?? null,
        ];
    }

    /**
     * The reaction's error, or the condition that the invocation failed on.
     *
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
