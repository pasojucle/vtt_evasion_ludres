<?php

declare(strict_types=1);

namespace App\Mapper;

use App\Dto\View\BadgeView;
use App\Entity\Interface\DisableableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class DisableableStatusMapper
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }
    public function mapToView(DisableableInterface $entity): BadgeView
    {
        $status = $entity->getDisableableStatus();
        return new BadgeView(
            value: $status->trans($this->translator),
            variant: $status->variant(),
            toggleStatusId:$entity->getDisableableId(),
        );
    }
}
