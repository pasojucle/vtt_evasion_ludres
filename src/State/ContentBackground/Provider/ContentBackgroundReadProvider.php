<?php

declare(strict_types=1);

namespace App\State\ContentBackground\Provider;

use App\Core\Contract\Provider\TurboStreamUpdateProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Core\Filter\FilterHydratorTrait;
use App\Dto\View\ContentBackground\ContentBackgroundView;
use App\Entity\Content;
use App\Mapper\ContentBackground\ContentBackgroundListMapper;

/**
 * @implements TurboStreamUpdateProviderInterface<Content>
 */
class ContentBackgroundReadProvider implements TurboStreamUpdateProviderInterface
{
    use FilterHydratorTrait;

    public function __construct(
        private ContentBackgroundListMapper $backgroundListMapper,
    ) {
    }

    public function getUpdateStreamView(object $data, ?HandlerContext $context = null): ContentBackgroundView
    {
        return $this->backgroundListMapper->mapToView(
            $data->getId(),
            $data->getBackgrounds(),
            $context,
        );
    }
}
