<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\TabContentInterface;

readonly class TabFrameView implements TabContentInterface
{
    public const string SKELETON_LIST = 'list';

    public const string SKELETON_LIST_FILTERED = 'list_filtered';

    public const string SKELETON_CARDS = 'cards';

    public function __construct(
        public string $id,
        public string $title,
        public string $url,
        public string $skeleton = self::SKELETON_LIST,
    ) {
    }

    public function getName(): string
    {
        return 'frame';
    }

    public function getTemplate(): string
    {
        return match ($this->skeleton) {
            self::SKELETON_CARDS => 'components/tab/_frame_skeleton_cards.html.twig',
            self::SKELETON_LIST_FILTERED => 'components/tab/_frame_skeleton_list_filtered.html.twig',
            default => 'components/tab/_frame_skeleton_list.html.twig'
        };
    }
}
