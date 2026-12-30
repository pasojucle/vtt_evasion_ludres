<?php

declare(strict_types=1);

namespace App\Mapper\ContentWidget;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\Filter\ContentWidgetFilter;
use App\Dto\View\EmptyView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\ListLoadMoreView;
use App\Entity\Content;
use App\Entity\ContentWidget;
use App\Entity\Enum\ContentWidgetType;
use App\Mapper\FilterChipsMapper;
use App\Service\CsrfTokenService;
use App\Service\PaginatorService;
use App\Service\UrlContextService;
use Dflydev\DotAccessData\Data;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ContentWidgetListMapper
{
    public function __construct(
        private ContentWidgetMapper $contentWidgetMapper,
        private FilterChipsMapper $filterChipsMapper,
        private UrlGeneratorInterface $urlGenerator,
        private UrlContextService $urlContextService,
        private TranslatorInterface $translator,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private CsrfTokenService $csrfTokenService,
    ) {
    }
    public function mapToView(
        Content $content,
        ContentWidgetFilter $filter,
        FilterConfigInterface $filterConfig,
        Paginator $paginatedWidgets,
        HandlerContext $context,
    ): ListLoadMoreView {
        $hasMoreWidgets = $context->page * PaginatorService::PAGINATOR_PER_PAGE < $paginatedWidgets->count();
        $queriyParams = $filter->toArray();
        $queriyParams['content'] = $content->getId();
        
        $type = $filter->type ?? ContentWidgetType::TEXT;
        $queriyParams['type'] = $type->value;

        $route = $context->route;
        $tokenId = $this->csrfTokenService->getTokenId(new ContentWidget());
        $tokenValue = $this->csrfTokenManager->getToken($tokenId)->getValue();
        $targetUrl = $this->urlContextService->generateTargetUrl($route, $queriyParams);

        return new ListLoadMoreView(
            id: sprintf('widgets-%s-%s', $type->value ?? 'text', $content->getId()),
            title: $type->title($this->translator),
            filterChips: $this->filterChipsMapper->mapToView(
                $filter,
                $filterConfig->getAdvancedFields(),
                'admin_content_widget_filter_delete',
                ['content' => $content->getId()],
            ),
            filterAction: new LinkView(
                url: $this->urlGenerator->generate('admin_content_widget_filter', $queriyParams),
                icon: 'lucide:settings-2',
                size: Size::ICON,
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                    new HtmlAttributeView('data-turbo-frame', '_top'),
                ],
            ),
            loadMoreAction: ($hasMoreWidgets)
                ? new LinkView(
                    label: 'Afficher plus',
                    url: $this->urlGenerator->generate('admin_content_widget_list', array_merge($queriyParams, ['page' => $context->page + 1])),
                    variant: ColorVariant::OUTLINE,
                    icon: 'lucide:chevron-down',
                )
                : null,
            counter: $paginatedWidgets->count(),
            items: array_map(
                fn (ContentWidget $widget) => $this->contentWidgetMapper->mapToView($widget, $targetUrl),
                iterator_to_array($paginatedWidgets)
            ),
            empty: new EmptyView(
                icon: $type->icon(),
                message: sprintf('Aucun %s', $type->trans($this->translator))
            ),
            sortableUrl: $this->urlContextService->generateUrl('admin_content_widget_reorder', [], $targetUrl),
            csrfToken: $tokenValue,
        );
    }
}
