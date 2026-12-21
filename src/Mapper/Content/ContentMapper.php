<?php

declare(strict_types=1);

namespace App\Mapper\Content;

use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\View\BadgeView;
use App\Dto\View\DropdownView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemView;
use App\Entity\Content;
use App\Service\CsrfTokenService;
use App\Service\UrlContextService;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class ContentMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private CsrfTokenService $csrfTokenService,
    ) {
    }

    public function mapToView(
        Content $content,
        string $targetUrl,
    ): ListItemView {
        $tokenId = $this->csrfTokenService->getTokenId(new Content());
        $tokenValue = $this->csrfTokenManager->getToken($tokenId)->getValue();

        return new ListItemView(
            id: (string) $content->getId(),
            prefix: 'content-item-%s',
            labels: [
                new LabelView($content->getTitle() ?? ''),
            ],
            indicators: $this->indicators($content),
            // status: $this->getStatus($content),
            // action: $this->getAction($content, $tokenValue),
            dropdown: $this->dropDown($content, $targetUrl),
            gridTemplateContent: 'grid-cols-[1fr_50px]'
        );
    }
    private function dropDown(Content $content, string $targetUrl): DropdownView
    {
        return  new DropdownView(
            menuItems: [
                new LinkView(
                    label: 'Modifier',
                    url: $this->urlContextService->generateUrl('admin_home_content_edit', ['content' => $content->getId()], $targetUrl),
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

    // private function getStatus(Content $content): ?BadgeView
    // {
    //     $status = $content->getStatus();
        
    //     return new BadgeView(
    //         $status->trans($this->translator),
    //         $status->variant(),
    //     );
    // }


    private function indicators(Content $content): array
    {
        $mediaType = $content->getMediaType();

        return [
            new BadgeView(
                value: $mediaType->icon(),
                variant: ColorVariant::ACCENT,
                size: Size::ICON
            ),
        ];
    }

    // private function getAction(Content $entity, string $csrfToken): ListActionViewInterface
    // {
    //     return new ToggleStatusView(
    //         url: $this->urlGenerator->generate('admin_content_toggle', ['content' => $entity->getId()]),
    //         csrfToken: $csrfToken,
    //         isActive: !$entity->isDisabled(),
    //     );
    // }
}
