<?php

declare(strict_types=1);

namespace App\Mapper\RegistrationStep;

use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\View\BadgeView;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemView;
use App\Entity\RegistrationStep;
use App\Service\UrlContextService;

class RegistrationStepMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        RegistrationStep $registrationStep,
        bool $isTrial,
        string $targetUrl,
    ): ListItemView {
        return new ListItemView(
            id: (string) $registrationStep->getId(),
            prefix: 'registrationStep-item',
            labels: [
                new LabelView($registrationStep->getTitle()),
            ],
            indicators: $this->indicators($registrationStep, $isTrial),
            dropdown: $this->dropDown($registrationStep, $targetUrl),
            gridTemplateRow: 'grid-cols-[20px_1fr]'
        );
    }
    private function dropDown(RegistrationStep $registrationStep, string $targetUrl): DropdownView
    {
        return  new DropdownView(
            menuItems: [
                new LinkView(
                    label: 'Modifier',
                    url: $this->urlContextService->generateUrl('admin_registration_step_edit', ['registrationStep' => $registrationStep->getId()], $targetUrl),
                    icon: 'lucide:pencil',
                    variant: ColorVariant::DROPDOWN,
                    htmlAttributes: [
                        new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                        new HtmlAttributeView('data-action', 'click->dropdown#close'),
                    ],
                ),

                new LinkView(
                    label: 'Supprimer',
                    url: $this->urlContextService->generateUrl('admin_registration_step_delete', [
                        'registrationStep' => $registrationStep->getId()
                        ], $targetUrl),
                    icon: 'lucide:delete',
                    variant: ColorVariant::DROPDOWN,
                    htmlAttributes: [
                        new HtmlAttributeView('data-turbo-frame', LinkView::MODAL_CONTENT),
                        new HtmlAttributeView('data-action', 'click->dropdown#close'),
                    ],
                ),
            ]
        );
    }

    private function indicators(RegistrationStep $registrationStep, bool $isTrial): array
    {
        $indicators = [];

        [$stateIcon, $stateColor, $icons] = ($isTrial)
            ? ['lucide:calendar-clock', ColorVariant::WARNING, $registrationStep->getTrialDisplayMode()->getIcons()]
            : ['lucide:calendar-check', ColorVariant::ACCENT, $registrationStep->getYearlyDisplayMode()->getIcons()];

        $indicators[] = new BadgeView(
            value: $stateIcon,
            variant: $stateColor,
            size: Size::ICON
        );
        
        $indicators[] = new BadgeView(
            value: $registrationStep->getCategory()->icon(),
            variant: ColorVariant::PINK,
            size: Size::ICON
        );

        foreach ($icons as $icon) {
            $indicators[] = new BadgeView(
                value: $icon,
                variant: ColorVariant::ACCENT,
                size: Size::ICON
            );
        }

        return $indicators;
    }
}
