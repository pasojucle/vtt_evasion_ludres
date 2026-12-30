<?php

declare(strict_types=1);

namespace App\Mapper\Product;

use App\Dto\Enum\ColorVariant;
use App\Dto\View\BadgeView;
use App\Entity\Product;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProductStatusMapper
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function mapToView(Product $entity): BadgeView
    {
        if ($entity->isDeleted()) {
            return new BadgeView(
                value :'Supprimée',
                variant: ColorVariant::DESTRUCTIVE,
                toggleStatusId: $entity->getDisableableId(),
            );
        }

        $status = $entity->getDisableableStatus();
        return new BadgeView(
            value: $status->trans($this->translator),
            variant: $status->variant(),
            toggleStatusId: $entity->getDisableableId(),
        );
    }
}
