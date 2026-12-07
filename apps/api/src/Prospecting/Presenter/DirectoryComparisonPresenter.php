<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Resource\ComparedFieldResource;
use App\Prospecting\Resource\DirectoryComparisonResource;
use App\Prospecting\Resource\EstablishmentResource;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\ComparedField;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\CompareWithDirectoryOutput;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\DirectoryComparison;

final class DirectoryComparisonPresenter implements CompareWithDirectoryOutput
{
    public private(set) DirectoryComparisonResource $resource;

    public function present(DirectoryComparison $comparison): void
    {
        $this->resource = new DirectoryComparisonResource(
            EstablishmentResource::of($comparison->establishment),
            array_map(static fn (ComparedField $field): ComparedFieldResource => new ComparedFieldResource($field->field, $field->inProspecter, $field->inDirectory, $field->difference), $comparison->fields),
        );
    }
}
