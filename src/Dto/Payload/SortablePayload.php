<?php

declare(strict_types=1);

namespace App\Dto\Payload;

use Symfony\Component\HttpFoundation\Request;

class SortablePayload
{
    public function __construct(
        public array $ids,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            $request->request->all('orderedIds'),
        );
    }
}
