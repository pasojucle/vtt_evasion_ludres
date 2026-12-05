<?php

declare(strict_types=1);

namespace App\Mapper\Slideshow;

use App\Dto\Enum\ColorVariant;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\Slideshow\DiskUsageView;
use App\Dto\View\Slideshow\UploadLabelView;
use App\Dto\View\WidgetView;
use App\Entity\SlideshowDirectory;
use App\Service\FileService;
use App\Service\UrlContextService;

class SlideshowWidgetsMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private FileService $fileService,
    ) {
    }


    public function mapToView(
        ?SlideshowDirectory $directory,
        string $targetUrl,
        int $totalDirectories,
        int $totalImages,
        int $diskUsage,
        string $allocatedDiskSpace
    ): array {
        $max = $this->fileService->humanToBytes($allocatedDiskSpace);
        $value = round($diskUsage / $max * 100, 1);

        $actionsImage = [];
        if ($directory) {
            $actionsImage[] =
                new UploadLabelView(
                    label: 'Télécharger',
                    variant: ColorVariant::PRIMARY,
                    icon: 'lucide:upload',
                );
        }

        return [
            new WidgetView(
                title: 'Espace disque',
                value: $this->fileService->bytesToHuman($max - $diskUsage),
                content: sprintf('libres sur %s', $allocatedDiskSpace),
                icon: 'lucide:database',
                variant: ($value < 85) ? ColorVariant::DEFAULT : ColorVariant::DESTRUCTIVE,
                addons:[
                    new DiskUsageView(
                        $value,
                        ($value < 85) ? ColorVariant::SUCCESS : ColorVariant::DESTRUCTIVE,
                    )
                ],
            ),
            new WidgetView(
                title: 'Répertoires',
                value: (string) $totalDirectories,
                content: 'crées',
                icon: 'lucide:folder',
                addons: [
                    new LinkView(
                        url: $this->urlContextService->generateUrl('admin_slideshow_directory_add', [], $targetUrl),
                        variant: ColorVariant::PRIMARY,
                        label: 'Ajouter',
                        icon: 'lucide:plus',
                        htmlAttributes: [
                            new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                        ],
                    )
                ]
            ),
            new WidgetView(
                title: 'Photos',
                value: (string) $totalImages,
                content: 'téléchargés',
                icon: 'lucide:camera',
                addons: $actionsImage,
            ),
        ];
    }
}
