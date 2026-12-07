<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;

/**
 * The fields a member chose to take from the company directory, with the directory's values. A field left out is
 * not chosen.
 */
final readonly class DirectoryExcerpt
{
    public function __construct(
        public ?string $corporateName = null,
        public ?string $form = null,
        public ?Siret $siret = null,
        public ?Address $address = null,
    ) {
    }

    public function choosesNothing(): bool
    {
        return !$this->revisesLegalIdentity() && null === $this->address;
    }

    public function revisesLegalIdentity(): bool
    {
        return null !== $this->corporateName || null !== $this->form || null !== $this->siret;
    }

    /**
     * The legal identity with the fields chosen, and the others as they are.
     */
    public function over(LegalIdentity $identity): LegalIdentity
    {
        return new LegalIdentity($this->corporateName ?? $identity->corporateName, $this->form ?? $identity->form, $identity->type, $this->siret ?? $identity->siret);
    }
}
