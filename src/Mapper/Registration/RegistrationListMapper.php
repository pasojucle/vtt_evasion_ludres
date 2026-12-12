<?php

declare(strict_types=1);

namespace App\Mapper\Registration;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\RoundedVariant;
use App\Dto\Enum\Size;
use App\Dto\Filter\RegistrationFilter;
use App\Dto\View\DropdownItemView;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\ListView;
use App\Entity\Member;
use App\Mapper\DropdownSettingsMapper;
use App\Mapper\FilterChipsMapper;
use App\Mapper\PaginatorMapper;
use App\Service\SeasonService;
use App\Service\UrlContextService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class RegistrationListMapper
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private DropdownSettingsMapper $dropdownSettingsMapper,
        private RegistrationMapper $registrationMapper,
        private FilterChipsMapper $filterChipsMapper,
        private PaginatorMapper $paginatorMapper,
        private SeasonService $seasonService,
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        Paginator $entities,
        HandlerContext $context,
        RegistrationFilter $filter,
        FilterConfigInterface $filterConfig,
    ): ListView {
        $currentPage = $context->page;
        $route = $context->route;
        $targetUrl = $this->urlContextService->encodeUrl($route, $filter->toQueryParams($currentPage));

        return new ListView(
            name: 'registration',
            title: 'Inscriptions',
            description: sprintf('Administration des inscriptions pour la saison %s.', $this->seasonService->getCurrentSeason()),
            items: array_map(
                fn (Member $entity) => $this->registrationMapper->mapToView($entity, $filter, $currentPage, $targetUrl),
                iterator_to_array($entities)
            ),
            dropdown: $this->dropdown($targetUrl, $filter),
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
        );
    }

    public function dropdown(string $targetUrl, RegistrationFilter $filter): DropdownView
    {
        return $this->dropdownSettingsMapper->mapToView(
            section: 'REGISTRATION',
            referer: $targetUrl,
            rounded: RoundedVariant::ROUNDED,
            menuItems: [
                new LinkView(
                    label: 'Exporter la sélection',
                    url: $this->urlGenerator->generate('admin_registrations_export', $filter->toArray()),
                    icon: 'lucide:file-down',
                    variant: ColorVariant::DROPDOWN,
                    htmlAttributes: [
                        new HtmlAttributeView('data-action', 'click->dropdown#close'),
                        new HtmlAttributeView('data-turbo', 'false')
                    ]
                ),
                new LinkView(
                    label: 'Étapes des inscriptions',
                    icon: 'lucide:settings',
                    url: $this->urlContextService->generateUrl('admin_registration_step_list', [], $targetUrl),
                    variant: ColorVariant::DROPDOWN,
                ),
                new LinkView(
                    label: 'Gestions des autorisations',
                    icon: 'lucide:settings',
                    url: $this->urlContextService->generateUrl('admin_agreement_list', [], $targetUrl),
                    variant: ColorVariant::DROPDOWN,
                ),
            ],
            actionItems: [
                new DropdownItemView(
                    label: 'Copier les emails de la séléction',
                    icon: 'lucide:clipboard-type',
                    htmlAttributes: [
                        new HtmlAttributeView('data-controller', 'email-to-clipboard'),
                        new HtmlAttributeView('data-action', 'click->email-to-clipboard#emailToClipboard click->dropdown#close'),
                        new HtmlAttributeView('data-email-to-clipboard-url-value', $this->urlGenerator->generate(
                            'admin_registrations_email_to_clipboard',
                            $filter->toArray()
                        )),
                    ],
                ),
            ],
        );
    }
}
