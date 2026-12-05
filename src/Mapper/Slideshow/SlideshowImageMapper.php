<?php

declare(strict_types=1);

namespace App\Mapper\Slideshow;

use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\DropdownVariant;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\Slideshow\SlideshowImageView;
use App\Entity\SlideshowImage;
use App\Service\UrlContextService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SlideshowImageMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }


    public function mapToView(
        SlideshowImage $image,
        string $location,
        string $targetUrl,
    ): SlideshowImageView {
        return new SlideshowImageView(
            path:$this->urlGenerator->generate('get_data_file', [
                'directory' => $location,
                'filename' => $image->getFilename(),
                'subDirectory' => $image->getDirectory()->getId(),
            ]),
            filename: $image->getFilename(),
            dropdown: $this->dropdown($image, $targetUrl),
        );
    }

    private function dropdown(SlideshowImage $image, string $targetUrl): DropdownView
    {
        return new DropdownView(
            variant: DropdownVariant::GOST,
            menuItems: [
                new LinkView(
                    label: 'Supprimer',
                    url: $this->urlContextService->generateUrl('admin_slideshow_image_delete', ['image' => $image->getId()], $targetUrl),
                    icon: 'lucide:delete',
                    variant: ColorVariant::DROPDOWN,
                    htmlAttributes: [
                        new HtmlAttributeView('data-turbo-frame', LinkView::MODAL_CONTENT),
                        new HtmlAttributeView('data-action', 'click->dropdown#close')
                    ],
                ),
            ]
        );
    }
}
