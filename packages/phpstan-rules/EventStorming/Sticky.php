<?php

declare(strict_types=1);

namespace Prospecter\PHPStan\EventStorming;

/**
 * A post-it of the event storming. Its slug names it in a link to the wall. Its label is in English, from its name,
 * that of its class or role. Its features are the titles of its use case's features, in French. A post-it of another
 * context, or of none of the context's modules, shows where a chain comes from or goes to. An external system is
 * answered by the contexts its adapters read, and by the published services they take. A published service is read by
 * what takes it in the other contexts. A command names the rights that its aggregates check (ADR 0193).
 */
final readonly class Sticky implements \JsonSerializable
{
    /**
     * @param list<string>    $features
     * @param list<string>    $answeredBy
     * @param list<Elsewhere> $answers
     * @param list<Elsewhere> $readBy
     * @param list<string>    $rights
     */
    public function __construct(
        public string $id,
        public string $slug,
        public StickyType $type,
        public string $label,
        public array $features,
        public string $name,
        public ?string $class,
        public string $context,
        public ?string $module,
        public ?string $detail = null,
        public array $answeredBy = [],
        public array $answers = [],
        public array $readBy = [],
        public array $rights = [],
        public bool $identifiesTheActor = false,
    ) {
    }

    public function isAUseCase(): bool
    {
        return \in_array($this->type, [StickyType::Command, StickyType::ReadModel], true);
    }

    public function withLabel(string $label): self
    {
        return clone ($this, ['label' => $label]);
    }

    /**
     * @param list<Elsewhere> $answers
     */
    public function withAnswers(array $answers): self
    {
        return clone ($this, ['answers' => $answers]);
    }

    /**
     * @param list<Elsewhere> $readBy
     */
    public function withReadBy(array $readBy): self
    {
        return clone ($this, ['readBy' => $readBy]);
    }

    /**
     * @return array<string, string|bool|list<string>|list<Elsewhere>|null>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'type' => $this->type->value,
            'label' => $this->label,
            'features' => $this->features,
            'name' => $this->name,
            'class' => $this->class,
            'context' => $this->context,
            'module' => $this->module,
            'detail' => $this->detail,
            'answeredBy' => $this->answeredBy,
            'answers' => $this->answers,
            'readBy' => $this->readBy,
            'rights' => $this->rights,
            'identifiesTheActor' => $this->identifiesTheActor,
        ];
    }
}
