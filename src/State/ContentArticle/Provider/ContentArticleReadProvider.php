<?php

declare(strict_types=1);

namespace App\State\ContentArticle\Provider;

use App\Core\Contract\Provider\TurboStreamUpdateProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Core\Filter\FilterHydratorTrait;
use App\Dto\View\ContentArticle\ContentArticlesView;
use App\Entity\Content;
use App\Mapper\ContentArticle\ContentArticleListMapper;

/**
 * @implements TurboStreamUpdateProviderInterface<Content>
 */
class ContentArticleReadProvider implements TurboStreamUpdateProviderInterface
{
    use FilterHydratorTrait;

    public function __construct(
        private ContentArticleListMapper $articleListMapper,
    ) {
    }

    public function getUpdateStreamView(object $data, ?HandlerContext $context = null): ContentArticlesView
    {
        return $this->articleListMapper->mapToView(
            contentId: $data->getId(),
            articles: $data->getArticles(),
            context: $context,
        );
    }
}
