<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Link\NotAWebAddress;

final readonly class Platforms
{
    /**
     * @param list<Platform> $platforms
     */
    private function __construct(private array $platforms)
    {
    }

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * @param list<string> $addresses
     *
     * @throws NotAWebAddress
     */
    public static function at(array $addresses): self
    {
        $once = [];

        foreach (array_map(Platform::at(...), $addresses) as $platform) {
            $once[$platform->address] ??= $platform;
        }

        return new self(array_values($once));
    }

    /**
     * @return list<string>
     */
    public function addresses(): array
    {
        return array_map(static fn (Platform $platform): string => $platform->address, $this->platforms);
    }

    /**
     * @return list<Platform>
     */
    public function all(): array
    {
        return $this->platforms;
    }
}
