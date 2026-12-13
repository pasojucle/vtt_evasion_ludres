<?php

declare(strict_types=1);

namespace App\Mapper\Registration;

use App\Core\Contract\View\ListActionViewInterface;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\RoundedVariant;
use App\Dto\Enum\Size;
use App\Dto\Filter\RegistrationFilter;
use App\Dto\View\BadgeView;
use App\Dto\View\DropdownItemView;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemUrlView;
use App\Dto\View\ListItemView;
use App\Entity\Licence;
use App\Entity\Member;
use App\Mapper\DropdownSettingsMapper;
use App\Mapper\Registration\RegistrationDropdownMapper;
use App\Service\UrlContextService;
use App\Service\UserService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class RegistrationMapper
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private DropdownSettingsMapper $dropdownSettingsMapper,
        private RegistrationDropdownMapper $registrationDropdownMapper,
        private UserService $userService,
        private TranslatorInterface $translator,
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        Member $entity,
        RegistrationFilter $filter,
        int $currentPage,
        string $targetUrl,
    ): ListItemView {
        $identity = $entity->getIdentity();
        $licence = $entity->getLastLicence();
        $state = $licence->getState();

        return new ListItemView(
            id: (string) $entity->getId(),
            prefix: 'registration-step-item',
            labels: [
                new LabelView($identity->getFullName()),
            ],
            indicators: $this->getIndicators($entity),
            status: new BadgeView(
                value:$state->shortTrans($this->translator),
                variant: $state->variant(),
            ),
            dropdown: $this->registrationDropdownMapper->mapToView($entity, $targetUrl),
            url: new ListItemUrlView($this->urlContextService->generateUrl("admin_user_show", ['user' => $entity->getId()], $targetUrl)),
            action: $this->getAction($licence, $currentPage, $filter),
            gridTemplateRow: 'grid-cols-1 lg:grid-cols-[1fr_112px]',
            gridTemplateContent: 'grid-cols-1 lg:grid-cols-[1fr_2fr]',
            gridTemplateBadges: 'grid-cols-[auto_90px] lg:grid-cols-[auto_180px]',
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

    private function getIndicators(Member $entity): array
    {
        $indicators = [];
        $licence = $entity->getLastLicence();
        $indicators[] = new BadgeView(
            value: $licence->getState()->icon(),
            variant: $licence->getState()->variant(),
            size: Size::ICON,
        );

        if (!$entity->getLastLicence()->getState()->isYearly()) {
            $indicators[] = new BadgeView(
                value: sprintf('%s/3', $this->userService->trialSessionsPresent($licence, $entity)),
                variant: ColorVariant::DEFAULT,
            );
        }
        $level = $entity->getLevel();
        $indicators[] = new BadgeView(
            value:$level->getTitle(),
            color: $level->getColor(),
        );

        return $indicators;
    }

    private function getAction(Licence $licence, ?int $currentPage, RegistrationFilter $filter): ?ListActionViewInterface
    {
        $state = $licence->getState();
        $params = [
            'licence' => $licence->getId(),
        ];
        if ($filterHash = $filter->toEncodedString($currentPage)) {
            $params['filter'] = $filterHash;
        }

        return match (true) {
            $state->toValidate() => new LinkView(
                label: 'Reçu',
                url: $this->urlGenerator->generate('admin_registration_receive', $params),
                icon: 'lucide:square-check-big',
                variant: ColorVariant::SUCCESS,
                size: Size::SM,
                title: 'Réceptionner le dossier d\'inscription',
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::MODAL_CONTENT)
                ],
            ),
            $state->toRegister() => new LinkView(
                label: 'Inscrit',
                url: $this->urlGenerator->generate('admin_registration_register', $params),
                icon: 'lucide:square-check-big',
                variant: ColorVariant::SUCCESS,
                size: Size::SM,
                title: 'Inscrire à la FFvélo',
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::MODAL_CONTENT)
                ],
            ),
            default => null,
        };
    }
}
