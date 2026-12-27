<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use Psr\Container\ContainerInterface;

/**
 * A subscription that names its payloads reacts to those only, as its bus rule filters them (ADR 0127).
 *
 * @phpstan-type Declared array{context: string, sources: list<string>, events: list<string>, payload?: array<string, mixed>, inbox: bool}
 */
final readonly class Subscriptions
{
    /**
     * @param ContainerInterface      $reactions     each subscription's reaction to each event, keyed by reactionKey()
     * @param array<string, Declared> $subscriptions keyed by name, in the file's order
     */
    public function __construct(private ContainerInterface $reactions, private array $subscriptions)
    {
    }

    public static function reactionKey(string $subscription, string $detailType): string
    {
        return $subscription.' '.$detailType;
    }

    /**
     * @return list<Reaction>
     */
    public function reactingTo(TransportedEvent $event): array
    {
        $listening = array_filter(
            $this->subscriptions,
            static fn (array $subscription): bool => in_array($event->source, $subscription['sources'], true) && in_array($event->detailType, $subscription['events'], true) && PayloadPattern::matches($event->payload, $subscription['payload'] ?? []),
        );

        return array_map(fn (string $name): Reaction => $this->reaction(self::reactionKey($name, $event->detailType)), array_keys($listening));
    }

    /**
     * @throws UnknownSubscription
     */
    public function named(string $name): Subscription
    {
        $declared = $this->subscriptions[$name] ?? throw UnknownSubscription::named($name);

        return new Subscription($name, $declared['context'], $declared['inbox']);
    }

    /**
     * @throws UnknownSubscription when it does not listen to the event
     */
    public function reactionOf(Subscription $subscription, TransportedEvent $event): Reaction
    {
        $key = self::reactionKey($subscription->name, $event->detailType);

        return $this->reactions->has($key) ? $this->reaction($key) : throw UnknownSubscription::notListeningTo($subscription->name, $event->detailType);
    }

    private function reaction(string $key): Reaction
    {
        $reaction = $this->reactions->get($key);

        return $reaction instanceof Reaction ? $reaction : throw new \LogicException(sprintf('The reaction %s is no reaction', $key));
    }
}
