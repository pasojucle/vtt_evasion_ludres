<?php

declare(strict_types=1);

namespace App\Mapper\ContentArticle;

use App\Dto\Enum\ColorVariant;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemView;
use App\Entity\ContentArticle;
use App\Service\UrlContextService;

class ContentArticleMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(ContentArticle $entity, string $targetUrl): ListItemView
    {
        $labels = [];
        $title = $entity->getTitle();
        if ($title) {
            $labels[] = new LabelView($title);
        }
        $labels[] = new LabelView(substr($entity->getText(), 0, 50));

        return new ListItemView(
            id: (string) $entity->getId(),
            prefix: 'article',
            labels: $labels,
            dropdown: $this->dropDown($entity, $targetUrl),
        );
    }

    private function dropDown(ContentArticle $article, string $targetUrl): DropdownView
    {
        return  new DropdownView(
            menuItems: [
                new LinkView(
                    label: 'Modifier',
                    url: $this->urlContextService->generateUrl('admin_content_article_edit', ['article' => $article->getId()], $targetUrl),
                    icon: 'lucide:pencil',
                    variant: ColorVariant::DROPDOWN,
                    htmlAttributes: [
                        new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                        new HtmlAttributeView('data-action', 'click->dropdown#close'),
                    ],
                ),
            ]
        );
    }
}
