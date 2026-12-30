<?php

declare(strict_types=1);

namespace App\Mapper\ContentArticle;

use App\Core\Dto\HandlerContext;
use App\Dto\View\ContentArticle\ContentArticlesView;
use App\Dto\View\EmptyView;
use App\Dto\View\ListView;
use App\Dto\View\TabListView;
use App\Entity\Content;
use App\Entity\ContentArticle;
use App\Service\UrlContextService;
use Doctrine\Common\Collections\Collection;

class ContentArticleListMapper
{
    public function __construct(
        private ContentArticleMapper $contentArticleMapper,
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        string $contentId,
        Collection $articles,
        HandlerContext $context,
    ): ContentArticlesView {
        $currentRoute = $context->route;
        $targetUrl = $this->urlContextService->encodeUrl($currentRoute, ['content' => $contentId]);

        return new ContentArticlesView(
            id: sprintf('articles-%s', $contentId),
            title: 'Articles',
            counter: $articles->count(),
            items: $articles
                ->map(fn (ContentArticle $article) => $this->contentArticleMapper->mapToView($article, $targetUrl))
                ->toArray(),
            empty: new EmptyView(icon: 'lucide:square-text', message: 'Aucun article'),
        );
    }
}
