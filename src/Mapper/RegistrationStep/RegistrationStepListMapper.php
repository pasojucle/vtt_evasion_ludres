<?php

declare(strict_types=1);

namespace App\Mapper\RegistrationStep;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\DropdownVariant;
use App\Dto\Enum\RoundedVariant;
use App\Dto\Enum\Size;
use App\Dto\Filter\RegistrationStepFilter;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\ListGroupView;
use App\Dto\View\ListItemGroupView;
use App\Entity\RegistrationStep;
use App\Mapper\FilterChipsMapper;
use App\Mapper\RegistrationStep\RegistrationStepMapper;
use App\Service\CsrfTokenService;
use App\Service\UrlContextService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class RegistrationStepListMapper
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private RegistrationStepMapper $registrationStepMapper,
        private FilterChipsMapper $filterChipsMapper,
        private UrlContextService $urlContextService,
        private CsrfTokenService $csrfTokenService,
        private CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function mapToView(
        array $registrationStepsByGroup,
        HandlerContext $context,
        RegistrationStepFilter $filter,
        FilterConfigInterface $filterConfig,
        bool $isTrial,
    ): ListGroupView {
        $route = $context->route;
        $currentPage = $context->page;
        $targetUrl = $this->urlContextService->generateTargetUrl($route, $filter->toQueryParams($currentPage));
        $tokenId = $this->csrfTokenService->getTokenId(new RegistrationStep());
        $tokenValue = $this->csrfTokenManager->getToken($tokenId)->getValue();

        return new ListGroupView(
            name: 'registrationStep',
            title: 'Étapes des inscriptions',
            description: 'Administration des étapes pour l\'inscription aux club.',
            groups: array_map(fn (array $group) => new ListItemGroupView(
                id: $group['id'],
                title: $group['title'],
                items: array_map(
                    fn (RegistrationStep $registrationStep) =>
                    $this->registrationStepMapper->mapToView($registrationStep, $isTrial, $targetUrl),
                    $group['steps']
                ),
                sortableUrl: $this->urlGenerator->generate('admin_registration_step_reorder', []),
                csrfToken: $tokenValue,
            ), $registrationStepsByGroup),
            dropdown: $this->dropdown($targetUrl),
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
                label: 'Ajouter une étapes',
                url: $this->urlContextService->generateUrl('admin_registration_step_add', [], $targetUrl),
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
        );
    }

    private function dropdown(string $targetUrl): DropdownView
    {
        return  new DropdownView(
            variant: DropdownVariant::BUTTON,
            rounded: RoundedVariant::ROUNDED,
            menuItems: [
                new LinkView(
                    label: 'Groupe des étapes d\'inscription',
                    url: $this->urlContextService->generateUrl('admin_registration_step_group_list', [], $targetUrl),
                    variant: ColorVariant::DROPDOWN,
                    icon: 'lucide:settings',
                ),
            ],
        );
    }
}
