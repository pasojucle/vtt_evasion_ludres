<?php

declare(strict_types=1);

namespace App\Dto\View\SecondHand;

use App\Core\Contract\View\ComponentViewInterface;
use App\Dto\View\BadgeView;
use App\Dto\View\DropdownView;
use App\Dto\View\LinkView;

class SecondHandDetailView implements ComponentViewInterface
{
    /**
     * @param array<int, array{path: string, filename: string}> $images
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $content,
        public string $price,
        public BadgeView $categoryBadge,
        public string $categoryName,
        public string $createdAt,
        public BadgeView $state,
        public array $images,
        public string $mainImagePath,
        public string $sellerName,
        public string $sellerEmail,
        public string $sellerPhone,
        public DropdownView $dropdown,
        public LinkView $fallback,
        public ?LinkView $buttonValidate = null,
    ) {
    }

    public function getName(): string
    {
        return 'view';
    }

    public function getTemplate(): string
    {
        return 'second_hand/admin/show.html.twig';
    }
}
