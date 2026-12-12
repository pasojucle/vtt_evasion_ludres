<?php

declare(strict_types=1);

namespace App\Mapper\Coverage;

use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\View\BadgeView;
use App\Dto\View\HtmlAttributeView;
use App\Dto\View\LabelView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemUrlView;
use App\Dto\View\ListItemView;
use App\Entity\Level;
use App\Entity\Licence;
use App\Entity\Member;
use App\Service\UrlContextService;

class CoverageMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
    ) {
    }

    public function mapToView(
        Member $entity,
        string $targetUrl,
    ): ListItemView {
        $identity = $entity->getIdentity();
        $licence = $entity->getLastLicence();

        return new ListItemView(
            id: (string) $entity->getId(),
            prefix: 'coverage-item',
            labels: [
                new LabelView($identity->getFullName()),
            ],
            indicators: $this->getIndicators($entity->getLevel()),
            url: new ListItemUrlView($this->urlContextService->generateUrl("admin_user_show", ['user' => $entity->getId()], $targetUrl)),
            action: $this->getAction($licence, $targetUrl),
            gridTemplateRow: 'grid-cols-1 md:grid-cols-[1fr_112px]',
            gridTemplateContent: 'grid-cols-1 md:grid-cols-[1fr_200px_100px]',
        );
    }

    private function getIndicators(?Level $level): array
    {
        $indicators = [];
        if ($level) {
            $indicators[] = new BadgeView(
                value:$level->getTitle(),
                color: $level->getColor(),
            );
        }

        return $indicators;
    }

    private function getAction(Licence $licence, ?string $targetUrl): LinkView
    {
        return new LinkView(
            label: 'Valider',
            url: $this->urlContextService->generateUrl('admin_coverage_validate', ['licence' => $licence->getId(), ], $targetUrl),
            icon: 'lucide:square-check-big',
            variant: ColorVariant::SUCCESS,
            size: Size::SM,
            title: 'Valider l\'asssurance',
            htmlAttributes: [
                new HtmlAttributeView('data-turbo-frame', LinkView::MODAL_CONTENT)
            ],
        );
    }
}
