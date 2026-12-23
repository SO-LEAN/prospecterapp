<?php

declare(strict_types=1);

namespace App\Shared;

use App\Shared\Resource\UploadResource;

/**
 * The browser sends the file to the bucket itself, so that a private file never passes through the API (ADR 0077).
 */
interface UploadForms
{
    public function prepareUpload(): UploadResource;
}
