<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;

final readonly class ContextStorming
{
    private const string COMMAND_HANDLER = CommandHandler::class;

    private const string EVENT_HANDLER = EventHandler::class;

    private const string QUERY_HANDLER = QueryHandler::class;

    private const string POLICY = Policy::class;

    private const string NOT_ALLOWED = NotAllowed::class;

    private const string CONTROLLERS = '\\Controller\\';

    private const string TOOLS = '\\Mcp\\';

    private const string ANYONE = 'public';

    private const string AI = 'mcp';

    private const string OPERATOR = 'operator';

    private const string SCHEDULE = 'schedule';

    private const string SCHEDULED_TASK = 'ScheduledTask';

    private const string AUTHENTICATOR = 'AuthenticatorInterface';

    private const string SOURCE = 'prospecter.';

    private const string PUBLISHED = 'Published to the other contexts';

    private const string PUBLISHED_SLUG = 'published';

    private const string OFFERED_ONLY = '/Offered only ([^.]+)/';

    private const string ENTRY = '__invoke';

    private const string SAVE = 'save';

    private const string REMOVE = 'remove';

    /**
     * @param array<string, list<string>> $titles        the titles of each use case's features, by its short name, or by its context and short name (Booking/OpenBooking)
     * @param array<array<mixed>>         $subscriptions the subscriptions of the delivery, by their name
     */
    public function __construct(private Facts $facts, private array $titles = [], private array $subscriptions = [])
    {
    }

    public function model(string $context): Model
    {
        $board = new Board();
        $this->stickTheCommands($board, $context);
        $this->stickThePolicies($board, $context);
        $this->stickTheTranslations($board, $context);
        $this->stickTheSubscribers($board, $context);
        $this->stickTheReadModels($board, $context);
        $this->stickTheProjections($board, $context);
        $this->stickTheActors($board, $context);
        $this->stickTheOffers($board, $context);

        return $board->model($context);
    }

    private function stickTheCommands(Board $board, string $context): void
    {
        foreach ($this->handlersOf($context, self::COMMAND_HANDLER) as $handler) {
            foreach ($handler->firstParameter() as $command) {
                $sticky = $this->useCaseOf(StickyType::Command, $command, $context, rights: $this->rightsCheckedBy($handler->name, $context));
                $board->stick($sticky);
                $this->tellWhatItChanges($board, $sticky, $handler->name, $context);
                $this->tellWhatItAsks($board, $sticky, $handler, $context);
            }
        }
    }

    private function tellWhatItChanges(Board $board, Sticky $useCase, string $handler, string $context): void
    {
        foreach ($this->reachedFrom($handler, self::ENTRY, $context, Layer::Application) as $intention) {
            if (new ClassName($intention->class)->isAnEvent()) {
                $this->stickTheEvent($board, $useCase, $intention, $context);
                continue;
            }
            $events = $this->reachedFrom($intention->class, $intention->method, $context, Layer::Domain);
            if ([] === $events && !$this->changes($intention)) {
                continue;
            }
            $aggregate = $this->stickyOf(StickyType::Aggregate, $intention->class, $context);
            $board->stick($aggregate);
            $board->link(new Link($useCase->id, $aggregate->id, $intention->method, $intention->certain));
            foreach ($events as $event) {
                $this->stickTheEvent($board, $aggregate, $event, $context, $intention->method);
            }
        }
        $this->tellWhatItCreates($board, $useCase, $handler, $context);
        $this->tellWhatItRemoves($board, $useCase, $handler, $context);
    }

    /**
     * A named constructor is an intention like the others, even when it records no event (ADR 0043, 0228).
     */
    private function tellWhatItCreates(Board $board, Sticky $useCase, string $handler, string $context): void
    {
        $saved = $this->classesItsRepositoriesTake($handler, self::SAVE, $context);
        foreach ($this->reachedFrom($handler, self::ENTRY, $context, Layer::Application, sought: self::createsItsClass(...)) as $creation) {
            if (\in_array($creation->class, $saved, true)) {
                $aggregate = $this->stickyOf(StickyType::Aggregate, $creation->class, $context);
                $board->stick($aggregate);
                $board->link(new Link($useCase->id, $aggregate->id, $creation->method, $creation->certain));
            }
        }
    }

    /**
     * A removal through a repository is an intention too, though no method of the aggregate carries it (ADR 0043,
     * 0228).
     */
    private function tellWhatItRemoves(Board $board, Sticky $useCase, string $handler, string $context): void
    {
        $changed = $this->aggregatesItChanges($handler, $context);
        foreach ($this->repositoryCalls($handler, self::REMOVE, $context) as $removal) {
            foreach (array_diff($removal->arguments, $changed) as $removed) {
                $aggregate = $this->stickyOf(StickyType::Aggregate, $removed, $context);
                $board->stick($aggregate);
                $board->link(new Link($useCase->id, $aggregate->id, certain: $removal->certain));
            }
        }
    }

    /**
     * @return list<string>
     */
    private function aggregatesItChanges(string $handler, string $context): array
    {
        $intentions = array_filter(
            $this->reachedFrom($handler, self::ENTRY, $context, Layer::Application),
            fn (Reached $intention): bool => $this->changes($intention) || [] !== $this->reachedFrom($intention->class, $intention->method, $context, Layer::Domain),
        );

        return array_values(array_map(static fn (Reached $intention): string => $intention->class, $intentions));
    }

    private static function createsItsClass(ClassName $target, Call $call): bool
    {
        return $target->isAnAggregate() && \in_array($call->target, $call->returns, true);
    }

    /**
     * @return list<string>
     */
    private function classesItsRepositoriesTake(string $handler, string $method, string $context): array
    {
        $calls = $this->repositoryCalls($handler, $method, $context);

        return array_merge(...array_map(static fn (Reached $call): array => $call->arguments, $calls));
    }

    /**
     * @return list<Reached>
     */
    private function repositoryCalls(string $handler, string $method, string $context): array
    {
        return $this->reachedFrom($handler, self::ENTRY, $context, Layer::Application, sought: static fn (ClassName $target, Call $call): bool => $target->isARepository() && $method === $call->targetMethod);
    }

    /**
     * @return list<string>
     */
    private function rightsCheckedBy(string $handler, string $context): array
    {
        $rights = [];
        foreach ($this->reachedFrom($handler, self::ENTRY, $context, Layer::Application) as $intention) {
            foreach ($this->reachedFrom($intention->class, $intention->method, $context, Layer::Domain, sought: $this->refusesAccess(...)) as $refusal) {
                $rights[] = Wording::ofIntention(new ClassName($refusal->class)->short());
            }
        }

        return array_values(array_unique($rights));
    }

    private function refusesAccess(ClassName $target): bool
    {
        return \in_array(self::NOT_ALLOWED, $this->facts->find($target->value)->parents ?? [], true);
    }

    /**
     * By command-query separation, a method that returns nothing changes its aggregate (ADR 0216).
     */
    private function changes(Reached $intention): bool
    {
        return \in_array($intention->method, $this->facts->find($intention->class)->changes ?? [], true);
    }

    /**
     * @param (\Closure(ClassName, Call): bool)|null $sought  by default, what the layer reaches
     * @param array<string, true>                    $visited
     *
     * @return list<Reached>
     */
    private function reachedFrom(string $class, string $method, string $context, Layer $layer, bool $certain = true, array $visited = [], ?\Closure $sought = null, ?Arm $arm = null): array
    {
        $sought ??= $layer->reaches(...);
        $visited[$class.'::'.$method] = true;
        $reached = [];
        foreach ($this->facts->callsFrom($class, $method) as $call) {
            if (isset($visited[$call->target.'::'.$call->targetMethod])) {
                continue;
            }
            $certainOnTheWay = $certain && !$call->conditional;
            $armOnTheWay = match (true) {
                !$call->conditional => $arm,
                $certain => $call->arm,
                default => null,
            };
            $target = new ClassName($call->target);
            if ($sought($target, $call)) {
                $reached[] = new Reached($call->target, $call->targetMethod, $certainOnTheWay, $armOnTheWay, $call->arguments);
            } elseif ($target->isOf($context) && $layer->goesThrough($target)) {
                $reached = [...$reached, ...$this->reachedFrom($call->target, $call->targetMethod, $context, $layer, $certainOnTheWay, $visited, $sought, $armOnTheWay)];
            }
        }

        return $reached;
    }

    private function stickTheEvent(Board $board, Sticky $cause, Reached $event, string $context, ?string $via = null): void
    {
        $sticky = $this->stickyOf(StickyType::Event, $event->class, $context);
        $board->stick($sticky);
        $board->link(new Link($cause->id, $sticky->id, $via, $event->certain, arm: $event->arm));
    }

    /**
     * @param array<string, true> $visited
     */
    private function tellWhatItAsks(Board $board, Sticky $useCase, ClassFacts $class, string $context, array $visited = []): void
    {
        $visited[$class->name] = true;
        foreach ($class->dependencies as $dependency) {
            $name = new ClassName($dependency);
            $facts = $this->facts->find($dependency);
            if ($name->isAPort() && $name->isOf($context)) {
                $system = $this->externalSystemOf($dependency, $context);
                $board->stick($system);
                $board->link(new Link($useCase->id, $system->id));
            } elseif ($name->isOf($context) && null !== $facts && !isset($visited[$dependency])) {
                $this->tellWhatItAsks($board, $useCase, $facts, $context, $visited);
            }
        }
    }

    private function externalSystemOf(string $port, string $context): Sticky
    {
        $adapters = array_values(array_filter($this->facts->classes(), static fn (ClassFacts $class): bool => $class->implements($port)));
        $read = array_unique(array_filter(array_map(
            static fn (string $dependency): ?string => new ClassName($dependency)->context(),
            array_merge(...array_map(static fn (ClassFacts $adapter): array => $adapter->dependencies, $adapters)),
        )));
        sort($read);
        $name = new ClassName($port);
        $detail = implode(', ', array_map(static fn (ClassFacts $adapter): string => new ClassName($adapter->name)->short(), $adapters));

        $answers = Elsewhere::sorted(array_merge(...array_map($this->servicesTakenBy(...), $adapters)));

        return new Sticky(StickyType::ExternalSystem->value.':'.$port, self::slugOf(StickyType::ExternalSystem, $name, $context), StickyType::ExternalSystem, Wording::ofIntention($name->short()), [], $name->short(), $port, (string) $name->context(), null, '' === $detail ? null : $detail, $read, $answers, identifiesTheActor: ActorPorts::identify($port));
    }

    /**
     * @return list<Elsewhere>
     */
    private function servicesTakenBy(ClassFacts $adapter): array
    {
        $handlers = array_merge(...array_map($this->handlersImplementing(...), $adapter->dependencies));

        return array_merge(...array_map(self::servicesAnsweredBy(...), $handlers));
    }

    /**
     * @return list<Elsewhere>
     */
    private static function servicesAnsweredBy(ClassFacts $handler): array
    {
        return array_map(
            static function (string $query) use ($handler): Elsewhere {
                $name = new ClassName($query);

                return new Elsewhere($name->context(), StickyType::ReadModel->value.':'.$name->short(), Wording::ofReadModel($name->short(), self::presentedBy($handler)));
            },
            $handler->firstParameter(),
        );
    }

    /**
     * @return list<ClassFacts>
     */
    private function handlersImplementing(string $service): array
    {
        return array_values(array_filter($this->facts->classes(), static fn (ClassFacts $class): bool => $class->implements(self::QUERY_HANDLER) && $class->implements($service)));
    }

    private static function presentedBy(ClassFacts $handler): ?string
    {
        $presented = implode(', ', array_map(static fn (string $class): string => new ClassName($class)->short(), $handler->presents));

        return '' === $presented ? null : $presented;
    }

    private function stickThePolicies(Board $board, string $context): void
    {
        foreach ($this->handlersOf($context, self::POLICY) as $policy) {
            $sticky = $this->reactionOf($board, $policy, $context);
            foreach ($policy->returns as $command) {
                $sent = $this->useCaseOf(StickyType::Command, $command, $context);
                $board->stick($sent);
                $board->link(new Link($sticky->id, $sent->id, certain: !$policy->mayReturnNothing, heard: $this->eventsLeadingTo($command, $policy)));
            }
        }
    }

    /**
     * @return list<string>
     */
    private function eventsLeadingTo(string $command, ClassFacts $policy): array
    {
        $calls = array_filter($this->facts->calls, static fn (Call $call): bool => $call->caller === $policy->name && $call->target === $command);
        $narrowed = array_intersect($policy->firstParameter(), array_merge(...array_map(static fn (Call $call): array => $call->firstParameter, array_values($calls))));

        return array_map(static fn (string $event): string => StickyType::Event->value.':'.$event, [] === $narrowed ? $policy->firstParameter() : array_values($narrowed));
    }

    private function reactionOf(Board $board, ClassFacts $reaction, string $context): Sticky
    {
        $sticky = $this->stickyOf(StickyType::Policy, $reaction->name, $context);
        $board->stick($sticky);
        foreach ($reaction->firstParameter() as $event) {
            $heard = $this->stickyOf(StickyType::Event, $event, $context);
            $board->stick($heard);
            $board->link(new Link($heard->id, $sticky->id));
        }

        return $sticky;
    }

    private function stickTheTranslations(Board $board, string $context): void
    {
        foreach ($this->handlersOf($context, self::EVENT_HANDLER) as $translator) {
            foreach ($this->reachedFrom($translator->name, self::ENTRY, $context, Layer::Application) as $published) {
                foreach ($translator->firstParameter() as $heard) {
                    $board->translate(StickyType::Event->value.':'.$heard, $this->stickyOf(StickyType::Event, $published->class, $context), $published->certain);
                }
            }
        }
    }

    private function stickTheSubscribers(Board $board, string $context): void
    {
        $source = self::SOURCE.strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $context));
        foreach ($board->stickiesOf(StickyType::Event) as $event) {
            if (!new ClassName((string) $event->class)->isAPublishedEvent() || $event->context !== $context) {
                continue;
            }
            foreach ($this->subscriptions as $subscription) {
                $reaction = $subscription['policy'] ?? $subscription['handler'] ?? null;
                if (\is_string($reaction) && self::listensTo($subscription, $source, $event->name)) {
                    $subscriber = $this->stickyOf(StickyType::Policy, $reaction, $context);
                    $board->stick($subscriber);
                    $board->link(new Link($event->id, $subscriber->id));
                }
            }
        }
    }

    /**
     * @param array<mixed> $subscription
     */
    private static function listensTo(array $subscription, string $source, string $event): bool
    {
        $sources = \is_array($subscription['sources'] ?? null) ? $subscription['sources'] : [];
        $events = \is_array($subscription['events'] ?? null) ? $subscription['events'] : [];

        return \in_array($source, $sources, true)
            && [] !== array_filter($events, static fn (mixed $name): bool => \is_string($name) && explode('.', $name)[0] === $event);
    }

    private function stickTheReadModels(Board $board, string $context): void
    {
        foreach ($this->handlersOf($context, self::QUERY_HANDLER) as $handler) {
            foreach ($handler->firstParameter() as $query) {
                $sticky = $this->useCaseOf(StickyType::ReadModel, $query, $context, self::presentedBy($handler), new ClassName($handler->name)->module(), $this->readersOf($handler));
                $board->stick($sticky);
                $this->tellWhatItAsks($board, $sticky, $handler, $context);
            }
        }
    }

    private function stickTheProjections(Board $board, string $context): void
    {
        foreach ($this->handlersOf($context, self::COMMAND_HANDLER) as $handler) {
            if (!$this->keepsFacts($handler->name, self::ENTRY, $context)) {
                continue;
            }
            foreach ($handler->firstParameter() as $command) {
                foreach (self::viewsOfTheModuleOf($board, $command) as $view) {
                    $board->link(new Link(StickyType::Command->value.':'.$command, $view->id));
                }
            }
        }
    }

    /**
     * @param array<string, true> $visited
     */
    private function keepsFacts(string $class, string $method, string $context, array $visited = []): bool
    {
        $visited[$class.'::'.$method] = true;

        return array_any($this->facts->callsFrom($class, $method), fn (Call $call): bool => $this->leadsToFacts($call, $context, $visited));
    }

    /**
     * @param array<string, true> $visited
     */
    private function leadsToFacts(Call $call, string $context, array $visited): bool
    {
        $target = new ClassName($call->target);
        if ($target->isAFactRepository()) {
            return true;
        }

        return $target->isOf($context) && !isset($visited[$call->target.'::'.$call->targetMethod]) && $this->keepsFacts($call->target, $call->targetMethod, $context, $visited);
    }

    /**
     * @return list<Sticky>
     */
    private static function viewsOfTheModuleOf(Board $board, string $command): array
    {
        $module = new ClassName($command)->module();

        return array_values(array_filter($board->stickiesOf(StickyType::ReadModel), static fn (Sticky $view): bool => $module === $view->module));
    }

    /**
     * @return list<Elsewhere>
     */
    private function readersOf(ClassFacts $handler): array
    {
        $services = array_filter($handler->interfaces, static fn (string $interface): bool => new ClassName($interface)->isAPublishedService());
        $readers = array_filter($this->facts->classes(), static fn (ClassFacts $class): bool => [] !== array_intersect($services, $class->dependencies));

        return Elsewhere::sorted(array_values(array_map(self::readerOf(...), $readers)));
    }

    private static function readerOf(ClassFacts $reader): Elsewhere
    {
        $port = array_find($reader->interfaces, static fn (string $interface): bool => new ClassName($interface)->isAPort());
        if (null === $port) {
            return new Elsewhere(null, null, new ClassName($reader->name)->short());
        }
        $name = new ClassName($port);

        return new Elsewhere($name->context(), StickyType::ExternalSystem->value.':'.$name->short(), Wording::ofIntention($name->short()));
    }

    private function stickTheActors(Board $board, string $context): void
    {
        foreach ($this->facts->classes() as $entrance) {
            $actors = $this->actorsEntering($entrance);
            $calls = array_values(array_filter($this->facts->calls, static fn (Call $call): bool => $call->caller === $entrance->name));
            foreach ([] === $actors ? [] : $this->useCasesSentBy($board, $calls) as $useCase) {
                foreach ($actors as $role) {
                    $actor = new Sticky(StickyType::Actor->value.':'.$role, StickyType::Actor->value.':'.$role, StickyType::Actor, Wording::ofActor($role), [], $role, null, $context, null);
                    $board->stick($actor);
                    $board->link(new Link($actor->id, $useCase));
                }
            }
        }
    }

    private function stickTheOffers(Board $board, string $context): void
    {
        foreach ($this->handlersOf($context, self::QUERY_HANDLER) as $handler) {
            foreach ($handler->firstParameter() as $query) {
                foreach ($this->classesHeldByThePresentersOf($handler) as $links) {
                    foreach ($links->offers as $parameter => $routes) {
                        $condition = $links->optionalParameters[$parameter] ?? null;
                        foreach ($this->commandsRoutedBy($board, $routes) as $command) {
                            $board->link(new Link(StickyType::ReadModel->value.':'.$query, $command, $parameter, null === $condition, self::whenOf($condition)));
                        }
                    }
                }
            }
        }
    }

    private static function whenOf(?string $description): ?string
    {
        return null !== $description && 1 === preg_match(self::OFFERED_ONLY, $description, $condition) ? $condition[1] : null;
    }

    /**
     * @return list<ClassFacts>
     */
    private function classesHeldByThePresentersOf(ClassFacts $handler): array
    {
        $presenters = array_filter($this->facts->classes(), static fn (ClassFacts $class): bool => array_any($handler->outputPorts, $class->implements(...)));
        $held = [];
        foreach ($presenters as $presenter) {
            $held = $this->heldFrom($presenter, $held);
        }

        return array_values($held);
    }

    /**
     * @param array<string, ClassFacts> $held
     *
     * @return array<string, ClassFacts>
     */
    private function heldFrom(ClassFacts $class, array $held): array
    {
        foreach ($class->holds as $name) {
            $facts = $this->facts->find($name);
            if (null !== $facts && !isset($held[$name])) {
                $held[$name] = $facts;
                $held = $this->heldFrom($facts, $held);
            }
        }

        return $held;
    }

    /**
     * @param list<string> $routes
     *
     * @return list<string> the commands' ids
     */
    private function commandsRoutedBy(Board $board, array $routes): array
    {
        $commands = [];
        foreach ($this->facts->classes() as $controller) {
            if (array_any($routes, static fn (string $route): bool => \in_array($route, $controller->routes, true))) {
                $calls = array_values(array_filter($this->facts->calls, static fn (Call $call): bool => $call->caller === $controller->name));
                $commands = [...$commands, ...array_filter($this->useCasesSentBy($board, $calls), static fn (string $id): bool => str_starts_with($id, StickyType::Command->value.':'))];
            }
        }

        return $commands;
    }

    /**
     * @return list<string>
     */
    private function actorsEntering(ClassFacts $entrance): array
    {
        $scheduled = self::implementsNamed($entrance, self::SCHEDULED_TASK);

        return [...($scheduled ? [self::SCHEDULE] : []), ...$this->actorsAsking($entrance)];
    }

    /**
     * @return list<string>
     */
    private function actorsAsking(ClassFacts $entrance): array
    {
        return match (true) {
            $entrance->console => [self::OPERATOR],
            self::implementsNamed($entrance, self::AUTHENTICATOR) => $this->rolesOfTheUsersCreatedBy($entrance),
            str_contains($entrance->name, self::CONTROLLERS) => [] === $entrance->roles ? [self::ANYONE] : $entrance->roles,
            str_contains($entrance->name, self::TOOLS) => [self::AI],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    private function rolesOfTheUsersCreatedBy(ClassFacts $authenticator): array
    {
        $created = array_filter($this->facts->calls, static fn (Call $call): bool => $call->caller === $authenticator->name && $call->isCreation());

        $rolesOfEachUser = array_values(array_map(fn (Call $call): array => $this->facts->find($call->target)->grants ?? [], $created));

        return array_values(array_unique(array_merge(...$rolesOfEachUser)));
    }

    /**
     * The generator names no delivery class and no Symfony class: it recognizes an interface by its short name.
     */
    private static function implementsNamed(ClassFacts $class, string $shortName): bool
    {
        return array_any($class->interfaces, static fn (string $interface): bool => $shortName === new ClassName($interface)->short());
    }

    /**
     * @param list<Call>          $calls
     * @param array<string, true> $visited
     *
     * @return list<string> the use cases' ids
     */
    private function useCasesSentBy(Board $board, array $calls, array $visited = []): array
    {
        $sent = [];
        foreach ($calls as $call) {
            $target = $call->target.'::'.$call->targetMethod;
            $useCases = self::useCasesNamed($board, $call->target);
            if ($call->isCreation()) {
                $sent = [...$sent, ...$useCases];
            } elseif ((null === new ClassName($call->target)->context() || [] !== $useCases) && !isset($visited[$target])) {
                $visited[$target] = true;
                $sent = [...$sent, ...$this->useCasesSentBy($board, $this->facts->callsFrom($call->target, $call->targetMethod), $visited)];
            }
        }

        return $sent;
    }

    /**
     * @return list<string> the use cases' ids
     */
    private static function useCasesNamed(Board $board, string $class): array
    {
        return array_values(array_filter([StickyType::Command->value.':'.$class, StickyType::ReadModel->value.':'.$class], $board->has(...)));
    }

    /**
     * @return list<ClassFacts>
     */
    private function handlersOf(string $context, string $kind): array
    {
        return array_values(array_filter(
            $this->facts->classes(),
            static fn (ClassFacts $class): bool => $class->implements($kind) && new ClassName($class->name)->isOf($context),
        ));
    }

    /**
     * Two contexts may name a use case alike, so a tag naming the use case's context wins.
     *
     * @return list<string>
     */
    private function titlesOf(ClassName $name): array
    {
        return $this->titles[$name->context().'/'.$name->short()] ?? $this->titles[$name->short()] ?? [];
    }

    /**
     * @param list<Elsewhere> $readBy
     * @param list<string>    $rights
     */
    private function useCaseOf(StickyType $type, string $class, string $context, ?string $detail = null, ?string $module = null, array $readBy = [], array $rights = []): Sticky
    {
        $name = new ClassName($class);
        $label = StickyType::ReadModel === $type ? Wording::ofReadModel($name->short(), $detail) : Wording::ofIntention($name->short());

        return new Sticky($type->value.':'.$class, self::slugOf($type, $name, $context), $type, $label, $this->titlesOf($name), $name->short(), $class, (string) $name->context(), $module ?? $name->module(), $detail, readBy: $readBy, rights: $rights);
    }

    private function stickyOf(StickyType $type, string $class, string $context): Sticky
    {
        $name = new ClassName($class);
        $detail = StickyType::Event === $type && $name->isAPublishedEvent() ? self::PUBLISHED : null;

        $label = StickyType::Policy === $type ? Wording::ofReaction($name->short()) : Wording::ofIntention($name->short());

        return new Sticky($type->value.':'.$class, self::slugOf($type, $name, $context), $type, $label, [], $name->short(), $class, (string) $name->context(), $name->module(), $detail);
    }

    private static function slugOf(StickyType $type, ClassName $name, string $context): string
    {
        $kind = StickyType::Event === $type && $name->isAPublishedEvent() ? self::PUBLISHED_SLUG : $type->value;
        $wall = $name->isOf($context) ? '' : $name->context().'/';

        return $wall.$kind.':'.$name->short();
    }
}
