<?php

declare(strict_types=1);

namespace App\Mapper\Message;

use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\View\BadgeView;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemView;
use App\Entity\Enum\LevelType;
use App\Entity\Message;
use App\Service\UrlContextService;

class MessageMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        Message $entity,
        string $targetUrl,
    ): ListItemView {
        return new ListItemView(
            id: (string) $entity->getId(),
            prefix: 'message-item',
            labels: [
                new LabelView($entity->getLabel()),
            ],
            indicators: $this->indicators($entity),
            dropdown: $this->dropDown($entity, $targetUrl),
            gridTemplateContent: 'grid-cols-[1fr_50px]',
        );
    }

    private function dropDown(Message $entity, string $targetUrl): DropdownView
    {
        $items = [
            new LinkView(
                label: 'Modifier',
                url: $this->urlContextService->generateUrl('admin_message_edit', ['message' => $entity->getId()], $targetUrl),
                icon: 'lucide:pencil',
                variant: ColorVariant::DROPDOWN,
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::SHEET_CONTENT),
                    new HtmlAttributeView('data-action', 'click->dropdown#close'),
                ],
            )
        ];

        if (!$entity->isProtected()) {
            $items[] = new LinkView(
                label: 'Supprimer',
                url: $this->urlContextService->generateUrl('admin_message_delete', ['message' => $entity->getId()], $targetUrl),
                icon: 'lucide:delete',
                variant: ColorVariant::DROPDOWN,
                htmlAttributes: [
                    new HtmlAttributeView('data-turbo-frame', LinkView::MODAL_CONTENT),
                    new HtmlAttributeView('data-action', 'click->dropdown#close'),
                ],
            );
        }

        return  new DropdownView(
            menuItems: $items
        );
    }

    private function indicators(Message $message): array
    {
        $levelType = $message->getLevelType();
        return (LevelType::NONE !== $levelType)
            ? [
                new BadgeView(
                    value: $levelType->getIcon(),
                    variant: ColorVariant::ACCENT,
                    size: Size::ICON
                ),
            ]
            : [];
    }
}
