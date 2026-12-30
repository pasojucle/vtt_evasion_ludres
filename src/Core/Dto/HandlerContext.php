<?php

declare(strict_types=1);

namespace App\Core\Dto;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;

readonly class HandlerContext
{
    public function __construct(
        public ?string $route,
        public array $routeParams,
        public array $queryParams,
        public int $page,
        public int $tab,
        public ?string $csrfToken,
        public ?string $encodedFallback,
        public ?object $parent,
    ) {
    }

    public static function fromRequest(Request $request, ?object $parent = null): self
    {
        return new self(
            route: $request->attributes->get('_route'),
            routeParams: $request->attributes->get('_route_params', []),
            queryParams: $request->query->all(),
            page: $request->query->getInt('page', 1),
            tab: $request->query->getInt('tab', 1),
            csrfToken: $request->request->get('csrfToken') ?? $request->query->get('csrfToken'),
            encodedFallback: $request->query->get('_redirect_to') ?? $request->request->get('_redirect_to'),
            parent: $parent,
        );
    }
}
