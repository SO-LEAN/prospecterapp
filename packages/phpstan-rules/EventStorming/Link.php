<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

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
