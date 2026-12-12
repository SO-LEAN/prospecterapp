<?php

declare(strict_types=1);

namespace Tests\App\Double;

use App\Shared\Typed;
use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;

/**
 * SQS as the client of the SDK reaches it, in memory: one queue per name, its messages kept in order, received ten
 * at most at a time with their attributes, and hidden once received, until deleted; it counts those waiting, visible
 * or hidden.
 */
final class InMemorySqs
{
    private const string URL = 'https://sqs.test/queue/';

    /** @var array<string, array<string, string>> the body of each message not deleted, by its receipt, by queue */
    private array $queues = [];
    /** @var array<string, true> the receipts received, hidden from the next receive */
    private array $received = [];
    /** @var array<string, array<string, string>> the string attributes of each message that has some, by its receipt */
    private array $attributes = [];
    private int $sent = 0;

    /**
     * @return list<array<string, mixed>> the messages of the queue not deleted, oldest first, decoded
     */
    public function messagesOf(string $queue): array
    {
        return array_values(array_map(static fn (string $body): array => Typed::document(json_decode($body, true, flags: \JSON_THROW_ON_ERROR)), $this->queues[$queue] ?? []));
    }

    /**
     * @param array<string, string> $attributes
     */
    public function send(string $queue, string $body, array $attributes = []): void
    {
        $receipt = 'receipt-'.++$this->sent;
        $this->queues[$queue][$receipt] = $body;
        $this->attributes[$receipt] = $attributes;
    }

    public function __invoke(CommandInterface $command): PromiseInterface
    {
        return Create::promiseFor(new Result(match ($command->getName()) {
            'GetQueueUrl' => ['QueueUrl' => self::URL.Typed::string($command['QueueName'])],
            'SendMessage' => $this->sendMessage($this->queueOf($command), Typed::string($command['MessageBody'])),
            'ReceiveMessage' => ['Messages' => $this->receive($this->queueOf($command), Typed::int($command['MaxNumberOfMessages'] ?? 1), $this->asksAllAttributes($command))],
            'DeleteMessage' => $this->delete($this->queueOf($command), Typed::string($command['ReceiptHandle'])),
            'GetQueueAttributes' => ['Attributes' => $this->countsOf($this->queueOf($command))],
            default => throw new \LogicException(sprintf('The SQS of the tests does not answer %s', $command->getName())),
        }));
    }

    private function asksAllAttributes(CommandInterface $command): bool
    {
        return in_array('All', Typed::array($command['MessageAttributeNames'] ?? []), true);
    }

    private function queueOf(CommandInterface $command): string
    {
        return substr(Typed::string($command['QueueUrl']), strlen(self::URL));
    }

    /**
     * @return array{MessageId: string}
     */
    private function sendMessage(string $queue, string $body): array
    {
        $this->send($queue, $body);

        return ['MessageId' => 'message-'.$this->sent];
    }

    /**
     * @return list<array{MessageId: string, ReceiptHandle: string, Body: string, MessageAttributes?: array<string, array{DataType: string, StringValue: string}>, MD5OfMessageAttributes?: string}>
     */
    private function receive(string $queue, int $most, bool $withAttributes): array
    {
        $visible = array_slice(array_diff_key($this->queues[$queue] ?? [], $this->received), 0, $most, true);
        $this->received += array_fill_keys(array_keys($visible), true);

        return array_map(fn (string $receipt, string $body): array => ['MessageId' => 'message-of-'.$receipt, 'ReceiptHandle' => $receipt, 'Body' => $body] + $this->attributesOf($receipt, $withAttributes), array_keys($visible), $visible);
    }

    /**
     * SQS gives a message's attributes only when asked, and leaves the key out when the message has none.
     *
     * @return array{MessageAttributes?: array<string, array{DataType: string, StringValue: string}>, MD5OfMessageAttributes?: string}
     */
    private function attributesOf(string $receipt, bool $asked): array
    {
        $attributes = $this->attributes[$receipt] ?? [];
        if (!$asked || [] === $attributes) {
            return [];
        }

        return [
            'MessageAttributes' => array_map(static fn (string $value): array => ['DataType' => 'String', 'StringValue' => $value], $attributes),
            'MD5OfMessageAttributes' => self::md5Of($attributes),
        ];
    }

    /**
     * The digest that SQS gives with string attributes, and that the SDK checks.
     *
     * @param array<string, string> $attributes
     */
    private static function md5Of(array $attributes): string
    {
        ksort($attributes);
        $encoded = '';
        foreach ($attributes as $name => $value) {
            $encoded .= self::piece($name).self::piece('String').pack('c', 0x01).self::piece($value);
        }

        return md5($encoded);
    }

    private static function piece(string $text): string
    {
        return pack('N', strlen($text)).$text;
    }

    /**
     * @return array{ApproximateNumberOfMessages: string, ApproximateNumberOfMessagesNotVisible: string}
     */
    private function countsOf(string $queue): array
    {
        $waiting = $this->queues[$queue] ?? [];
        $hidden = count(array_intersect_key($waiting, $this->received));

        return ['ApproximateNumberOfMessages' => (string) (count($waiting) - $hidden), 'ApproximateNumberOfMessagesNotVisible' => (string) $hidden];
    }

    /**
     * @return array{}
     */
    private function delete(string $queue, string $receipt): array
    {
        unset($this->queues[$queue][$receipt]);

        return [];
    }
}
