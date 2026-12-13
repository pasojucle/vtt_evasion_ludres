<?php

declare(strict_types=1);

namespace App\Mapper\RegistrationStepGroup;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\Filter\RegistrationStepGroupFilter;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\ListView;
use App\Entity\RegistrationStepGroup;
use App\Mapper\FilterChipsMapper;
use App\Mapper\PaginatorMapper;
use App\Mapper\RegistrationStepGroup\RegistrationStepGroupMapper;
use App\Service\CsrfTokenService;
use App\Service\UrlContextService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class RegistrationStepGroupListMapper
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private RegistrationStepGroupMapper $registrationStepGroupMapper,
        private PaginatorMapper $paginatorMapper,
        private FilterChipsMapper $filterChipsMapper,
        private UrlContextService $urlContextService,
        private CsrfTokenService $csrfTokenService,
        private CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function mapToView(
        Paginator $entities,
        HandlerContext $context,
        RegistrationStepGroupFilter $filter,
        FilterConfigInterface $filterConfig,
    ): ListView {
        $route = $context->route;
        $currentPage = $context->page;
        $targetUrl = $this->urlContextService->generateTargetUrl($route, $filter->toQueryParams($currentPage));
        $tokenId = $this->csrfTokenService->getTokenId(new RegistrationStepGroup());
        $tokenValue = $this->csrfTokenManager->getToken($tokenId)->getValue();

        return new ListView(
            name: 'registrationStepGroup',
            title: 'Groupes des étapes d\'inscriptions',
            description: 'Administration les groupes des étapes pour l\'inscription aux club.',
            items: array_map(
                fn (RegistrationStepGroup $registrationStepGroup) =>
                $this->registrationStepGroupMapper->mapToView($registrationStepGroup, $targetUrl),
                iterator_to_array($entities)
            ),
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
            addItem: new LinkView(
                label: 'Ajouter un groupe',
                url: $this->urlContextService->generateUrl('admin_registration_step_group_add', [], $targetUrl),
                icon: 'lucide:plus',
                variant: ColorVariant::DEFAULT,
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                    new HtmlAttributeView('data-action', 'click->dropdown#close'),
                ],
            ),
            fallback: new LinkView(
                url: $this->urlContextService->decodeUrl($context->encodedFallback),
                variant: ColorVariant::GOST,
                icon: 'lucide:chevron-left',
                size: Size::SM,
                label: 'Retour',
            ),
            sortableUrl: $this->urlGenerator->generate('admin_registration_step_group_reorder', []),
            csrfToken: $tokenValue,
        );
    }
}
