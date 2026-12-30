<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ComponentHandler;
use App\Core\Handler\ListPaginatedHandler;
use App\Entity\Content;
use App\State\Content\Provider\ContentListProvider;
use App\State\Content\Provider\ContentReadProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/param')]
class ContentController extends AbstractController
{
    #[Route('/contenus', name: 'admin_content_list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function list(
        Request $request,
        ContentListProvider $provider,
        ListPaginatedHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $provider,
        );
    }

    #[Route('/contenu/{content}', name: 'admin_content_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Request $request,
        ContentReadProvider $provider,
        Content $content,
        ComponentHandler $handler,
    ): Response {
        return $handler->handle($request, $provider, $content);
    }
}
