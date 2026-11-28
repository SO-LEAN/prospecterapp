<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

/**
 * A port that only identifies the actor stands on no wall: what reads a published service through it leads to the
 * actor of the first use case that asks it instead. The member's AI is a badge, which a link never shows.
 */
final readonly class ActorLandings
{
    private const string AI = 'mcp';

    /**
     * @param list<Model> $models
     *
     * @return list<Model>
     */
    public static function of(array $models): array
    {
        $landings = array_merge(...array_map(self::landingsIn(...), $models));

        return array_map(static fn (Model $model): Model => $model->withStickies(array_map(static fn (Sticky $sticky): Sticky => self::landed($sticky, $landings), $model->stickies)), $models);
    }

    /**
     * @param array<string, string> $landings
     */
    private static function landed(Sticky $sticky, array $landings): Sticky
    {
        return $sticky->withReadBy(array_map(static fn (Elsewhere $reader): Elsewhere => $reader->withSlug($landings[$reader->context.'/'.$reader->slug] ?? $reader->slug), $sticky->readBy));
    }

    /**
     * @return array<string, string> the slug of the actor each port that identifies it leads to, by its context and slug
     */
    private static function landingsIn(Model $model): array
    {
        $landings = [];
        foreach ($model->stickies as $port) {
            $actor = $port->identifiesTheActor ? self::actorAsking($model, $port) : null;
            if (null !== $actor) {
                $landings[$model->context.'/'.$port->slug] = $actor->slug;
            }
        }

        return $landings;
    }

    private static function actorAsking(Model $model, Sticky $port): ?Sticky
    {
        $useCases = array_map(static fn (Link $asks): string => $asks->from, array_filter($model->links, static fn (Link $link): bool => $port->id === $link->to));
        $actors = array_filter($model->stickies, static fn (Sticky $sticky): bool => StickyType::Actor === $sticky->type && self::AI !== $sticky->name);
        $sends = array_find($model->links, static fn (Link $link): bool => \in_array($link->to, $useCases, true) && array_any($actors, static fn (Sticky $actor): bool => $actor->id === $link->from));

        return null === $sends ? null : array_find($actors, static fn (Sticky $actor): bool => $actor->id === $sends->from);
    }
}
