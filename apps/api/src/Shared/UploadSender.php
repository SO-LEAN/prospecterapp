<?php

declare(strict_types=1);

namespace App\Shared;

use App\Shared\Resource\UploadResource;
use Symfony\Component\HttpFoundation\File\File;

/**
 * The API sends the file as a browser does, because the bucket takes a private file only through an upload form
 * (ADR 0172).
 */
interface UploadSender
{
    public function upload(UploadResource $form, File $file): void;
}
