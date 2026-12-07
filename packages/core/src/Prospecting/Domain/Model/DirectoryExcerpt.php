<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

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
}
