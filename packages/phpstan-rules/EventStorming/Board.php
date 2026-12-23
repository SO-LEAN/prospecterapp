<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

/**
 * Its order depends on nothing but its post-its and arrows: two generations of the same code give the same model.
 */
final class Board
{
    /** @var array<string, Sticky> */
    private array $stickies = [];

    /** @var array<string, Link> */
    private array $links = [];

    public function stick(Sticky $sticky): void
    {
        $this->stickies[$sticky->id] ??= $sticky;
    }

    public function has(string $id): bool
    {
        return isset($this->stickies[$id]);
    }

    /**
     * @return list<Sticky>
     */
    public function stickiesOf(StickyType $type): array
    {
        return array_values(array_filter($this->stickies, static fn (Sticky $sticky): bool => $type === $sticky->type));
    }

    public function link(Link $link): void
    {
        $this->links[$link->from."\n".$link->to."\n".$link->via] ??= $link;
    }

    /**
     * The arrows into the published event are certain only when the translator always publishes it (ADR 0229).
     */
    public function translate(string $heard, Sticky $published, bool $certain): void
    {
        $this->stick($published);
        foreach ($this->links as $key => $link) {
            $moved = match ($heard) {
                $link->to => new Link($link->from, $published->id, $link->via, $certain && $link->certain, $link->when, $link->arm),
                $link->from => new Link($published->id, $link->to, $link->via, $link->certain, $link->when, $link->arm),
                default => \in_array($heard, $link->heard, true) ? $link->hearing($heard, $published->id) : null,
            };
            if (null !== $moved) {
                unset($this->links[$key]);
                $this->link($moved);
            }
        }
        unset($this->stickies[$heard]);
    }

    public function model(string $context): Model
    {
        ksort($this->stickies);
        ksort($this->links);

        return new Model($context, $this->modulesOf($context), array_values($this->stickies), array_values($this->links));
    }

    /**
     * @return list<string>
     */
    private function modulesOf(string $context): array
    {
        $modules = [];
        foreach ($this->stickies as $sticky) {
            if ($context === $sticky->context && null !== $sticky->module) {
                $modules[$sticky->module] = $sticky->module;
            }
        }
        sort($modules);

        return $modules;
    }
}
