<?php

declare(strict_types=1);

namespace App\Dto\Payload;

use App\Entity\SlideshowDirectory;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SlideshowImagePayload
{
    public function __construct(
        public ?SlideshowDirectory $directory,
        public ?UploadedFile $uploadFile = null,
    ) {
    }
}
