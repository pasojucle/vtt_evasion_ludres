<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\TabContentInterface;

readonly class UploadFileView implements TabContentInterface
{
    public function __construct(
        public string $alt,
        public ?string $filename,
        public ?string $filePath,
        public ?string $label = null,
    ) {
    }
    public function getName(): string
    {
        return 'upload';
    }

    public function getTemplate(): string
    {
        return 'components/_upload_file.html.twig';
    }
}
