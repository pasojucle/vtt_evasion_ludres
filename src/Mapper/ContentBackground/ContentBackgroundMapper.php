<?php

declare(strict_types=1);

namespace App\Mapper\ContentBackground;

use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\DropdownVariant;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\ImageView;
use App\Dto\View\LinkView;
use App\Entity\Background;
use App\Service\UrlContextService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ContentBackgroundMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function mapToView(
        Background $background,
        string $location,
        string $targetUrl,
    ): ImageView {
        return new ImageView(
            path:$this->urlGenerator->generate('get_data_file', [
                'directory' => $location,
                'filename' => $background->getFilename(),
            ]),
            filename: $background->getFilename(),
            dropdown: $this->dropdown($background, $targetUrl),
        );
    }

    private function dropdown(Background $background, string $targetUrl): DropdownView
    {
        return new DropdownView(
            variant: DropdownVariant::GOST,
            menuItems: [
                new LinkView(
                    label: 'Supprimer',
                    url: $this->urlContextService->generateUrl('admin_background_delete', ['background' => $background->getId()], $targetUrl),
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
