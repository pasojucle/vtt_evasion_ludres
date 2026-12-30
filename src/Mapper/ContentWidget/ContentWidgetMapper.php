<?php

declare(strict_types=1);

namespace App\Mapper\ContentWidget;

use App\Core\Contract\View\ListActionViewInterface;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\View\BadgeView;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemView;
use App\Dto\View\ToggleStatusView;
use App\Entity\ContentWidget;
use App\Mapper\DisableableStatusMapper;
use App\Service\CsrfTokenService;
use App\Service\UrlContextService;
use DateTimeImmutable;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class ContentWidgetMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UrlGeneratorInterface $urlGenerator,
        private CsrfTokenService $csrfTokenService,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private DisableableStatusMapper $disableableStatusMapper,
    ) {
    }

    public function mapToView(
        ContentWidget $entity,
        string $targetUrl,
    ): ListItemView {
        $id = (string) $entity->getId();
        $tokenId = $this->csrfTokenService->getTokenId($entity);
        $tokenValue = $this->csrfTokenManager->getToken($tokenId)->getValue();

        return new ListItemView(
            id: $id,
            prefix: 'widget',
            labels: [
                new LabelView($entity->getTitle())
            ],
            indicators: $this->indicators($entity),
            status: $this->disableableStatusMapper->mapToView($entity),
            dropdown: $this->dropDown($entity, $targetUrl),
            action: $this->getAction($entity, $tokenValue),
            gridTemplateRow: 'grid-cols-[20px_1fr_50px]',
            gridTemplateContent: 'grid-cols-1 md:grid-cols-[2fr_1fr]',
            gridTemplateBadges: 'grid-cols-[1fr_1fr_30px]',
        );
    }

    private function dropDown(ContentWidget $widget, string $targetUrl): DropdownView
    {
        return  new DropdownView(
            menuItems: [
                new LinkView(
                    label: 'Modifier',
                    url: $this->urlContextService->generateUrl('admin_content_widget_edit', ['widget' => $widget->getId()], $targetUrl),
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

    private function indicators(ContentWidget $widget): array
    {
        $type = $widget->getType();
        $indicators = [
            new BadgeView(
                value: $type->icon(),
                variant: ColorVariant::ACCENT,
                size: Size::ICON
            ),
        ];

        $startAt = $widget->getStartAt();
        $endAt = $widget->getEndAt();
        if ($startAt && $endAt) {
            $now = new DateTimeImmutable();
            $isCompleted = $endAt < $now;
            $isPending = $now < $endAt;

            $indicators[] = new BadgeView(
                value: $isCompleted ? 'lucide:clock-fading' : 'lucide:clock',
                variant: match (true) {
                    $isCompleted => ColorVariant::DESTRUCTIVE,
                    $isPending => ColorVariant::ACCENT,
                    default => ColorVariant::SUCCESS
                },
                size: Size::ICON
            );
        }

        return $indicators;
    }

    private function getAction(ContentWidget $widget, string $csrfToken): ListActionViewInterface
    {
        return new ToggleStatusView(
            url: $this->urlGenerator->generate('admin_content_widget_toggle', ['widget' => $widget->getId()]),
            csrfToken: $csrfToken,
            isActive: !$widget->isDisabled(),
        );
    }
}
