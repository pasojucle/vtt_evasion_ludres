<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionDirectHandler;
use App\Core\Handler\ActionFormHandler;
use App\Core\Handler\ActionJsonHandler;
use App\Core\Handler\ActionStreamDeleteFilterHandler;
use App\Core\Handler\ActionStreamFilterHandler;
use App\Core\Handler\ComponentStreamHandler;
use App\Dto\Filter\ContentWidgetFilter;
use App\Dto\Payload\SortablePayload;
use App\Entity\Content;
use App\Entity\ContentWidget;
use App\Form\Admin\ContentWidgetType;
use App\State\ContentBackground\Provider\ContentBackgroundReadProvider;
use App\State\ContentWidget\Processor\ContentWidgetReorderProcessor;
use App\State\ContentWidget\Processor\ContentWidgetToggleProcessor;
use App\State\ContentWidget\Processor\ContentWidgetUpdateProcessor;
use App\State\ContentWidget\Provider\ContentWidgetReadProvider;
use App\State\ContentWidget\Provider\ContentWidgetUpdateProvider;
use App\State\DisableableToggleProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/param/content-background', name: 'admin_content_background')]
class ContentBackgroundController extends AbstractController
{
    #[Route('/content/{content}', name: '_list', requirements:['content' => '\w+'], methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function widgets(
        Request $request,
        ContentBackgroundReadProvider $provider,
        Content $content,
        ComponentStreamHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $provider,
            $content
        );
    }

    #[Route('/content/filter/{content}', name: '_filter', requirements:['content' => '\w+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function filter(
        Request $request,
        ContentWidgetReadProvider $provider,
        Content $content,
        ActionStreamFilterHandler $handler
    ): Response {
        return $handler->handle(
            $request,
            $content,
            $provider,
        );
    }

    #[Route('/delete/filter/{content}', name: '_filter_delete', requirements:['content' => '\w+'], methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteFilter(
        Request $request,
        ContentWidgetReadProvider $provider,
        Content $content,
        ActionStreamDeleteFilterHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $content,
            ContentWidgetFilter::class,
            $provider,
        );
    }

    #[Route('/edit/{widget}', name: '_edit', requirements:['widget' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminContentWidgetEdit(
        Request $request,
        ContentWidgetUpdateProvider $provider,
        ContentWidgetUpdateProcessor $processor,
        ContentWidget $widget,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $widget,
            $provider,
            $processor,
            ContentWidgetType::class
        );
    }

    #[Route('/reorder', name: '_reorder', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function reorder(
        Request $request,
        ContentWidgetReorderProcessor $processor,
        ActionJsonHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            SortablePayload::fromRequest($request),
            $processor
        );
    }

    #[Route('/toggle/{widget}', name: '_toggle', requirements:['widget' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function toggle(
        Request $request,
        DisableableToggleProvider $provider,
        ContentWidgetToggleProcessor $processor,
        ContentWidget $widget,
        ActionDirectHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $widget,
            $provider,
            $processor
        );
    }
}
