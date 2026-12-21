<?php

declare(strict_types=1);

namespace App\Mapper\Content;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\Filter\ContentFilter;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\ListView;
use App\Entity\Content;
use App\Mapper\FilterChipsMapper;
use App\Mapper\PaginatorMapper;
use App\Service\CsrfTokenService;
use App\Service\UrlContextService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class ContentListMapper
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private FilterChipsMapper $filterChipsMapper,
        private PaginatorMapper $paginatorMapper,
        private ContentMapper $contentMapper,
        private UrlContextService $urlContextService,
        private CsrfTokenService $csrfTokenService,
        private CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function mapToView(
        Paginator $entities,
        HandlerContext $context,
        ContentFilter $filter,
        FilterConfigInterface $filterConfig,
    ): ListView {
        $route = $context->route;
        $currentPage = $context->page;
        $targetUrl = $this->urlContextService->generateTargetUrl($route, $filter->toQueryParams($currentPage));
        $tokenId = $this->csrfTokenService->getTokenId(new Content());
        $tokenValue = $this->csrfTokenManager->getToken($tokenId)->getValue();

        return new ListView(
            name: 'content',
            title: 'Contenu des pages',
            description: 'Administration du contenu de la page d\'accueil et des pages de présentation du club et de l\'école VTT.',
            items: array_map(fn (Content $entity) => $this->contentMapper->mapToView($entity, $targetUrl), iterator_to_array($entities)),
            paginator: $this->paginatorMapper->mapToView($entities, $route, $currentPage, $filter),
            advancedFilter: new LinkView(
                url: $this->urlGenerator->generate('admin_fiter_advanced', array_merge(['route' => $route], $filter->toQueryParams())),
                icon: 'lucide:settings-2',
                size: Size::ICON,
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                    new HtmlAttributeView('data-action', 'click->dropdown#close'),
                ],
            ),
            filterChipViews: $this->filterChipsMapper->mapToView($filter, $filterConfig->getAdvancedFields(), $filterConfig->getRouteName()),
            // addItem: new LinkView(
            //     label: 'Ajouter un contenu',
            //     url: $this->urlContextService->generateUrl('admin_home_content_add', [], $targetUrl),
            //     icon: 'lucide:plus',
            //     variant: ColorVariant::DEFAULT,
            //     htmlAttributes: [
            //         new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
            //     ],
            // ),
            // sortableUrl: $this->urlContextService->generateUrl('admin_content_reorder', [], $targetUrl),
            // csrfToken: $tokenValue,
        );
    }
}
