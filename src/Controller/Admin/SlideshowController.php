<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionFormHandler;
use App\Dto\Payload\SlideshowImagePayload;
use App\Entity\SlideshowDirectory;
use App\Entity\SlideshowImage;
use App\Form\Admin\SlideshowDirectoryType;
use App\Form\Admin\SlideshowImageType;
use App\State\SlideshowDirectory\Processor\SlideshowDirectoryDeleteProcessor;
use App\State\SlideshowDirectory\Processor\SlideshowDirectoryProcessor;
use App\State\SlideshowDirectory\Processor\SlideshowDirectoryUpdateProcessor;
use App\State\SlideshowDirectory\Provider\SlideshowDirectoryDeleteProvider;
use App\State\SlideshowDirectory\Provider\SlideshowDirectoryProvider;
use App\State\SlideshowDirectory\Provider\SlideshowDirectoryUpdateProvider;
use App\State\SlideshowImage\Processor\SlideshowImageDeleteProcessor;
use App\State\SlideshowImage\Provider\SlideshowImageDeleteProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/diaporama', name: 'admin_slideshow_')]
class SlideshowController extends AbstractController
{
    #[Route('/{directory}', name: 'list', defaults:['directory' => null], methods: ['GET', 'POST'])]
    #[IsGranted('SLIDESHOW_LIST')]
    public function adminSlideshowList(
        Request $request,
        SlideshowDirectoryProvider $provider,
        SlideshowDirectoryProcessor $processor,
        ?SlideshowDirectory $directory,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            new SlideshowImagePayload($directory),
            $provider,
            $processor,
            SlideshowImageType::class,
        );
    }
    
    #[Route('/directory/add', name: 'directory_add', methods: ['GET', 'POST'])]
    #[IsGranted('SLIDESHOW_ADD')]
    public function adminSlideshowDirectory_add(
        Request $request,
        SlideshowDirectoryUpdateProvider $provider,
        SlideshowDirectoryUpdateProcessor $processor,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            new SlideshowDirectory(),
            $provider,
            $processor,
            SlideshowDirectoryType::class,
        );
    }

    #[Route('/directory/edit/{directory}', name: 'directory_edit', requirements:['directory' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('SLIDESHOW_EDIT', 'directory')]
    public function adminSlideshowDirectory_edit(
        Request $request,
        SlideshowDirectoryUpdateProvider $provider,
        SlideshowDirectoryUpdateProcessor $processor,
        SlideshowDirectory $directory,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $directory,
            $provider,
            $processor,
            SlideshowDirectoryType::class,
        );
    }

    #[Route('/directory/delete/{directory}', name: 'directory_delete', methods: ['GET', 'POST'])]
    #[IsGranted('SLIDESHOW_EDIT', 'directory')]
    public function adminSlideshowDirectoryDelete(
        Request $request,
        SlideshowDirectoryDeleteProvider $provider,
        SlideshowDirectoryDeleteProcessor $processor,
        SlideshowDirectory $directory,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $directory,
            $provider,
            $processor
        );
    }

    #[Route('/image/delete/{image}', name: 'image_delete', methods: ['GET', 'POST'])]
    #[IsGranted('SLIDESHOW_EDIT', 'image')]
    public function adminSlideshowImageDelete(
        Request $request,
        SlideshowImageDeleteProvider $provider,
        SlideshowImageDeleteProcessor $processor,
        SlideshowImage $image,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $image,
            $provider,
            $processor
        );
    }
}
