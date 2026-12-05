<?php

declare(strict_types=1);

namespace App\Mapper\Slideshow;

use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\DropdownVariant;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\Slideshow\SlideshowDirectoryView;
use App\Entity\SlideshowDirectory;
use App\Service\UrlContextService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SlideshowDirectoryMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function mapToView(
        SlideshowDirectory $directory,
        string $targetUrl,
    ): SlideshowDirectoryView {
        return new SlideshowDirectoryView(
            url: $this->urlGenerator->generate('admin_slideshow_list', ['directory' => $directory->getId()]),
            name: $directory->getName(),
            dropdown: $this->dropdown($directory, $targetUrl)
        );
    }

    private function dropdown(SlideshowDirectory $directory, string $targetUrl): DropdownView
    {
        return new DropdownView(
            variant: DropdownVariant::GOST,
            menuItems: [
                new LinkView(
                    label: 'Modifier',
                    url: $this->urlContextService->generateUrl('admin_slideshow_directory_edit', ['directory' => $directory->getId()], $targetUrl),
                    icon: 'lucide:pencil',
                    variant: ColorVariant::DROPDOWN,
                    htmlAttributes: [
                        new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                        new HtmlAttributeView('data-action', 'click->dropdown#close')
                    ],
                ),
                new LinkView(
                    label: 'Supprimer',
                    url: $this->urlContextService->generateUrl('admin_slideshow_directory_delete', ['directory' => $directory->getId()], $targetUrl),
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
