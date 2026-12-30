<?php

declare(strict_types=1);

namespace App\Core\Handler;

use App\Core\Contract\Provider\ComponentProviderInterface;
use App\Core\Contract\Provider\TurboStreamUpdateProviderInterface;
use App\Core\Contract\View\ComponentViewInterface;
use App\Core\Dto\HandlerContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

readonly class ComponentStreamHandler
{
    public function __construct(
        private Environment $twig,
    ) {
    }

    public function handle(
        Request $request,
        TurboStreamUpdateProviderInterface $provider,
        object $object,
    ): Response {
        $view = $provider->getUpdateStreamView(
            $object,
            HandlerContext::fromRequest($request),
        );

        return new Response(
            $this->renderView($view->getStreamTemplate(), $view),
            Response::HTTP_OK,
            ['Content-Type' => 'text/vnd.turbo-stream.html', ]
        );
    }

    private function renderView(string $template, $view): string
    {
        return $this->twig->render($template, [
            $view->getName() => $view
        ]);
    }
}
