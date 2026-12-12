<?php

declare(strict_types=1);

namespace App\Dto\View;

readonly class ListItemGroupView
{
    /**
     * @param ListItemView[] $items
     */
    public function __construct(
        public int $id,
        public string $title,
        public array $items,
        public ?string $sortableUrl = null,
        public ?string $csrfToken = null,
    ) {
    }

    public function getName(): string
    {
        return "group";
    }

    public function getTemplate(): string
    {
        return "components/list/_list_group.html.twig";
    }
}
