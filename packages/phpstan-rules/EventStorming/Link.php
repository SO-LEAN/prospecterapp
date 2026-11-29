<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

/**
 * An arrow between two post-its, through a method or a link when one carries it. An uncertain link happens only
 * under a condition, or could not be read for sure. Its condition is in English when the code writes it. An event
 * recorded in an arm of an exclusive choice tells that arm: the events of another arm of its choice never come with it.
 * A link from a policy to the command it sends names the events it hears that lead to that command.
 */
final readonly class Link implements \JsonSerializable
{
    /**
     * @param list<string> $heard
     */
    public function __construct(public string $from, public string $to, public ?string $via = null, public bool $certain = true, public ?string $when = null, public ?Arm $arm = null, public array $heard = [])
    {
    }

    /**
     * The link once another event takes the place of one it names as heard.
     */
    public function hearing(string $instead, string $event): self
    {
        return clone ($this, ['heard' => array_map(static fn (string $heard): string => $instead === $heard ? $event : $heard, $this->heard)]);
    }

    /**
     * @return array{from: string, to: string, via: string|null, certain: bool, when: string|null, arm: array{choice: string, index: int}|null, heard: list<string>}
     */
    public function jsonSerialize(): array
    {
        return ['from' => $this->from, 'to' => $this->to, 'via' => $this->via, 'certain' => $this->certain, 'when' => $this->when, 'arm' => $this->arm?->jsonSerialize(), 'heard' => $this->heard];
    }
}
