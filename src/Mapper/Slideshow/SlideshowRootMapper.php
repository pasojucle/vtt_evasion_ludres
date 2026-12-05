<?php

declare(strict_types=1);

namespace App\Mapper\Slideshow;

use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\DropdownVariant;
use App\Dto\Enum\RoundedVariant;
use App\Dto\Enum\Size;
use App\Dto\Payload\SlideshowImagePayload;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\Slideshow\SlideshowView;
use App\Entity\Parameter;
use App\Entity\SlideshowDirectory;
use App\Entity\SlideshowImage;
use App\Mapper\Slideshow\SlideshowImageMapper;
use App\Service\FileLocation\SlideshowFileLocation;
use App\Service\UrlContextService;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SlideshowRootMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UrlGeneratorInterface $urlGenerator,
        private SlideshowFileLocation $slideshowFileLocation,
        private SlideshowDirectoryMapper $slideshowDirectoryMapper,
        private SlideshowImageMapper $slideshowImageMapper,
        private SlideshowWidgetsMapper $slideshowWidgetsMapper,
    ) {
    }

    /**
     * @param SlideshowDirectory[] $directories
     * @param Parameter[] $parameters
     */
    public function mapToView(
        ?SlideshowImagePayload $payload,
        array $directories,
        int $totalDirectories,
        ?Collection $slideshowImages,
        int $totalImages,
        array $parameters,
        int $diskUsage,
        string $allocatedDiskSpace,
        HandlerContext $context
    ): SlideshowView {
        $directory = $payload->directory;
        $currentRoute = $context->route;
        $targetUrl = $this->urlContextService->encodeUrl($currentRoute, ['directory' => $directory?->getId()]);
        $location = $this->slideshowFileLocation->getBaseDirectoryName();

        return new SlideshowView(
            id: (string)($directory?->getId() ?? 'root'),
            title: 'Diaporama',
            description: 'Administration du diaporama, avec création des répertoires et téléchargement des photos.',
            widgets: $this->slideshowWidgetsMapper->mapToView($directory, $targetUrl, $totalDirectories, $totalImages, $diskUsage, $allocatedDiskSpace),
            directory: $directory
                ? new LinkView(
                    url: $this->urlGenerator->generate('admin_slideshow_list', ['directory' => $directory->getId()]),
                    label: $directory->getName(),
                )
                : null,
            directories: array_map(
                fn (SlideshowDirectory $directory) =>
                $this->slideshowDirectoryMapper->mapToView($directory, $targetUrl),
                $directories
            ),
            images: $slideshowImages
                ? $slideshowImages->map(
                    fn (SlideshowImage $image) =>
                    $this->slideshowImageMapper->mapToView($image, $location, $targetUrl)
                )->toArray()
                : [],
            dropZone: null !== $directory,
            dropdown: $this->dropdown($parameters, $targetUrl),
            fallback:  new LinkView(
                url: $this->urlContextService->decodeUrl($context->encodedFallback),
                variant: ColorVariant::GOST,
                icon: 'lucide:chevron-left',
                size: Size::SM,
                label: 'Retour',
            ),
        );
    }

    private function dropdown(array $parameters, string $fallback): DropdownView
    {
        return new DropdownView(
            variant: DropdownVariant::BUTTON,
            rounded: RoundedVariant::ROUNDED,
            menuItems:array_map(fn (Parameter $parameter) => new LinkView(
                label: $parameter->getLabel(),
                url: $this->urlContextService->generateUrl('admin_parameter_edit', ['parameter' => $parameter->getId()], $fallback),
                icon: 'lucide:settings-2',
                variant: ColorVariant::DROPDOWN,
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                    new HtmlAttributeView('data-action', 'click->dropdown#close')
                ],
            ), $parameters),
        );
    }
}
