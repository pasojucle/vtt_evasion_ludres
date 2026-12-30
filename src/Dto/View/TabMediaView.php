<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\TabContentInterface;

readonly class TabMediaView implements TabContentInterface
{
    public function __construct(
        public string $tabId,
        public UploadFileView $uploadFile,
    ) {
    }
    public function getName(): string
    {
        return 'content';
    }

    public function getTemplate(): string
    {
        return 'components/tab/tab_media.html.twig';
    }
}
