<?php

declare(strict_types=1);

namespace App\Mapper\SecondHand;

use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\DropdownVariant;
use App\Dto\Enum\RoundedVariant;
use App\Dto\Enum\Size;
use App\Dto\View\BadgeView;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LinkView;
use App\Dto\View\SecondHand\SecondHandDetailView;
use App\Entity\Enum\SecondHandStateEnum;
use App\Entity\SecondHand;
use App\Model\Currency;
use App\Service\UrlContextService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class SecondHandDetailMapper
{
    public function __construct(
        private TranslatorInterface $translator,
        private UrlContextService $urlContextService,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function mapToView(SecondHand $secondHand, array $images, string $defaultImage, HandlerContext $context): SecondHandDetailView
    {
        $currentRoute = $context->route;
        $targetUrl = $this->urlContextService->generateTargetUrl($currentRoute, ['secondHand' => $secondHand->getId()]);

        $identity = $secondHand->getMember()->getIdentity();
        $category = $secondHand->getCategory();
        $state = $secondHand->getState();

        return new SecondHandDetailView(
            id: $secondHand->getId(),
            name: $secondHand->getName(),
            content: $secondHand->getContent(),
            price: (new Currency($secondHand->getPrice()))->__toString(),
            categoryBadge: new BadgeView(
                $category->getIcon(),
                ColorVariant::ACCENT,
                Size::ICON,
            ),
            categoryName: $category->getName(),
            createdAt: $secondHand->getCreatedAt()->format('d/m/Y'),
            state: new BadgeView(
                $state->trans($this->translator),
                $state->variant(),
                Size::LG,
            ),
            images: $images,
            mainImagePath: $this->getMainImagePath($images, $defaultImage),
            sellerName: $identity->getFullName(),
            sellerEmail: $identity->getEmail(),
            sellerPhone: $identity->getMobile(),
            dropdown: $this->dropdown($secondHand, $targetUrl, $context->encodedFallback),
            fallback:  new LinkView(
                url: $this->urlContextService->decodeUrl($context->encodedFallback),
                variant: ColorVariant::GOST,
                icon: 'lucide:chevron-left',
                size: Size::SM,
                label: 'Retour',
            ),
            buttonValidate: $this->buttonValidate($secondHand),
        );
    }

    private function dropdown(SecondHand $secondHand, string $targetUrl, string $fallback): DropdownView
    {
        return new DropdownView(
            variant: DropdownVariant::BUTTON,
            rounded: RoundedVariant::ROUNDED,
            menuItems: [
                new LinkView(
                    url: $this->urlContextService->generateUrl('admin_second_hand_edit', [
                        'secondHand' => $secondHand->getId(),
                    ], $targetUrl),
                    variant: ColorVariant::DROPDOWN,
                    label: 'Modifier',
                    icon: 'lucide:pencil'
                ),
                new LinkView(
                    url: $this->urlContextService->generateUrl('admin_second_hand_delete', [
                        'secondHand' => $secondHand->getId(),
                    ], $fallback),
                    variant: ColorVariant::DROPDOWN,
                    label: 'Supprimer',
                    icon: 'lucide:delete',
                    htmlAttributes: [
                        new HtmlAttributeView('data-turbo-frame', LinkView::MODAL_CONTENT),
                        new HtmlAttributeView('data-action', 'click->dropdown#close'),
                    ],
                ),
            ]
        );
    }


    private function getMainImagePath(array $images, string $defaultImage): string
    {
        if (!empty($images)) {
            return $images[array_key_first($images)]['path'];
        }
        return $defaultImage;
    }

    private function buttonValidate(SecondHand $secondHand): ? LinkView
    {
        if (SecondHandStateEnum::DRAFT === $secondHand->getState()) {
            return new LinkView(
                url: $this->urlGenerator->generate('admin_second_hand_validate', [
                    'secondHand' => $secondHand->getId(),
                ]),
                variant: ColorVariant::SUCCESS,
                label: 'Valider',
                icon: 'lucide:square-check-big',
            );
        }

        return null;
    }
}
