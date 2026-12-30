<?php

declare(strict_types=1);

namespace App\Mapper\ContentBackground;

use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\DropdownVariant;
use App\Dto\Enum\RoundedVariant;
use App\Dto\Enum\Size;
use App\Dto\View\ContentBackground\ContentBackgroundView;
use App\Dto\View\DropdownView;
use App\Dto\View\EmptyView;
use App\Dto\View\LinkView;
use App\Dto\View\TabListView;
use App\Entity\Background;
use App\Entity\Content;
use App\Service\FileLocation\BackgroundFileLocation;
use App\Service\UrlContextService;
use Doctrine\Common\Collections\Collection;

class ContentBackgroundListMapper
{
    public function __construct(
        private ContentBackgroundMapper $contentBackgroundMapper,
        private BackgroundFileLocation $backgroundFileLocation,
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        string $contentId,
        Collection $backgrounds,
        HandlerContext $context
    ): ContentBackgroundView {
        $currentRoute = $context->route;
        $targetUrl = $this->urlContextService->encodeUrl($currentRoute, ['content' => $contentId]);
        $location = $this->backgroundFileLocation->getBaseDirectoryName();

        return new ContentBackgroundView(
            id: sprintf('backgrounds-%s', $contentId),
            title: 'Images de fond',
            counter: $backgrounds->count(),
            items: $backgrounds->map(
                fn (Background $background) =>
                $this->contentBackgroundMapper->mapToView($background, $location, $targetUrl)
            )->toArray(),
            empty: new EmptyView(
                icon: 'lucide:image',
                message: 'Aucune image de fond',
            ),
        );
    }
}
