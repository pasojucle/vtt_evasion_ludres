<?php

declare(strict_types=1);

namespace App\Mapper\RegistrationStepGroup;

use App\Dto\Enum\ColorVariant;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemView;
use App\Entity\RegistrationStepGroup;
use App\Service\UrlContextService;

class RegistrationStepGroupMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        RegistrationStepGroup $registrationStepGroup,
        string $targetUrl,
    ): ListItemView {
        return new ListItemView(
            id: (string) $registrationStepGroup->getId(),
            prefix: 'registrationStepGroup-item',
            labels: [
                new LabelView($registrationStepGroup->getTitle()),
            ],
            dropdown: $this->dropDown($registrationStepGroup, $targetUrl),
            gridTemplateRow: 'grid-cols-[20px_1fr]'
        );
    }

    private function dropDown(RegistrationStepGroup $registrationStepGroup, string $targetUrl): DropdownView
    {
        return  new DropdownView(
            menuItems: [
                new LinkView(
                    label: 'Modifier',
                    url: $this->urlContextService->generateUrl('admin_registration_step_group_edit', ['registrationStepGroup' => $registrationStepGroup->getId()], $targetUrl),
                    icon: 'lucide:pencil',
                    variant: ColorVariant::DROPDOWN,
                    htmlAttributes: [
                        new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                        new HtmlAttributeView('data-action', 'click->dropdown#close'),
                    ],
                ),

                new LinkView(
                    label: 'Supprimer',
                    url: $this->urlContextService->generateUrl('admin_registration_step_group_delete', [
                        'registrationStepGroup' => $registrationStepGroup->getId()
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
}
