<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionDirectHandler;
use App\Core\Handler\ListPaginatedHandler;
use App\Dto\DtoTransformer\ContentDtoTransformer;
use App\Dto\DtoTransformer\PaginatorDtoTransformer;
use App\Entity\Content;
use App\Entity\Enum\ContentKindEnum;
use App\Form\Admin\ContentType;
use App\Form\Admin\HomeBackgroundsType;
use App\Repository\ContentRepository;
use App\Repository\MessageRepository;
use App\Service\OrderByService;
use App\Service\PaginatorService;
use App\Service\ProjectDirService;
use App\State\Content\Processor\ContentToggleProcessor;
use App\State\Content\Provider\ContentListProvider;
use App\State\Content\Provider\ContentToggleProvider;
use App\UseCase\Content\SetContent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/param')]
class ContentController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderByService $orderByService,
        private readonly ContentRepository $contentRepository,
        private readonly PaginatorDtoTransformer $paginatorDtoTransformer,
        private readonly ContentDtoTransformer $contentDtoTransformer,
        private readonly SetContent $setContent,
    ) {
    }

    #[Route('/page/accueil/contenus', name: 'admin_home_content_list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function listHome(
        Request $request,
        ContentListProvider $provider,
        ListPaginatedHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $provider,
        );
        $form = $this->createForm(HomeBackgroundsType::class, $this->contentRepository->findOneByRoute('home'));
        $form->handleRequest($request);
        if ($request->isMethod('POST') && $form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Enregistrement effectué.');
        }

        $query = $this->contentRepository->findContentQuery($route, $kind);
        $contents = $paginator->paginateFromRequest($query, $request, PaginatorService::PAGINATOR_PER_PAGE);

        return $this->render('content/admin/home_contents.html.twig', [
            'contents' => $contents,
            'form' => $form->createView(),
            'paginator' => $this->paginatorDtoTransformer->fromEntities($contents, ['route' => $route, 'kind' => $kind->value]),
            'current_route' => $route,
            'kind' => $kind,
        ]);
    }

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

    #[Route('/page/accueil/contenu', name: 'admin_home_content_add', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminHomeContentAdd(
        Request $request,
        ?Content $content
    ): Response {
        return new Response();
    }

    #[Route('/page/accueil/contenu/{content}', name: 'admin_home_content_edit', methods: ['GET', 'POST'], defaults:['content' => null])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminHomeContentEdit(
        Request $request,
        ?Content $content
    ): Response {
        $form = $this->createForm(ContentType::class, $content, [
            'allowed_kinds' => [ContentKindEnum::HOME_FLASH, ContentKindEnum::HOME_CONTENT],
        ]);

        $form->handleRequest($request);
        if ($request->isMethod('POST') && $form->isSubmitted() && $form->isValid()) {
            $content = $this->setContent->execute($form, $request);
            $contents = $this->contentRepository->findByRoute('home', $content->getKind());
            $this->orderByService->resetOrders($contents);

            return $this->redirectToRoute('admin_home_content_list', [
                'route' => $content->getRoute(),
                'kind' => $content->getKind()->value,
            ]);
        }

        return $this->render('content/admin/edit.html.twig', [
            'content' => $this->contentDtoTransformer->fromEntity($content),
            'form' => $form->createView(),
        ]);
    }

    #[Route('/contenu/{content}', name: 'admin_content_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminContentEdit(
        Request $request,
        ContentDtoTransformer $contentDtoTransformer,
        MessageRepository $messageRepository,
        Content $content
    ): Response {
        $form = $this->createForm(ContentType::class, $content, [
            'allowed_kinds' => [ContentKindEnum::CARROUSEL_AND_TEXT, ContentKindEnum::VIDEO_AND_TEXT],
        ]);

        $form->handleRequest($request);
        if ($request->isMethod('POST') && $form->isSubmitted() && $form->isValid()) {
            $this->setContent->execute($form, $request);

            return $this->redirectToRoute('admin_content_list');
        }

        return $this->render('content/admin/edit.html.twig', [
            'content' => $contentDtoTransformer->fromEntity($content),
            'form' => $form->createView(),
            'settings' => [
                'messages' => (!empty($content->getParameters())) ? $messageRepository->findByIds($content->getParameters()) : null,
            ],
        ]);
    }

    #[Route('/supprimer/contenu/{content}', name: 'admin_content_delete', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminContentDelete(
        Request $request,
        Content $content
    ): Response {
        $response = new Response("OK", Response::HTTP_OK);
        $form = $this->createForm(FormType::class, null, [
            'action' => $request->getUri(),
            'attr' => ['data-action' => 'turbo:submit-end->modal#handleFormSubmit']
        ]);
        $route = $content->getRoute();
        $kind = $content->getKind();

        $form->handleRequest($request);
        if ($request->isMethod('POST') && $form->isSubmitted()) {
            if ($form->isValid()) {
                $this->entityManager->remove($content);
                $this->entityManager->flush();

                $contents = $this->contentRepository->findByRoute($route, $kind);
                $this->orderByService->resetOrders($contents);

                return $this->redirectToRoute('admin_home_content_list', [
                'kind' => $kind->value,
            ]);
            }

            $response = new Response(null, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->render('content/admin/delete.modal.html.twig', [
            'content' => $content,
            'form' => $form->createView(),
            'type' => 'destructive',
        ], $response);
    }

    #[Route('/reordonner/contenu', name: 'admin_content_reorder', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function reorder(
        Request $request,
    ): Response {
        // $route = $content->getRoute();
        // $newOrder = (int) $request->request->get('newOrder');
        // $contents = $this->contentRepository->findByRoute($route, $content->getKind());

        // $this->orderByService->setNewOrders($content, $contents, $newOrder);

        return new Response();
    }

    #[Route('/file/content/delete/{content}', name: 'admin_content_file_delete', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminFileContentDelete(
        ProjectDirService $projectDir,
        Content $content
    ): Response {
        $filename = $content->getFilename();
        $filesystem = new Filesystem();
        $filePath = $projectDir->path('uploads_directory_path', $filename);
        if ($filesystem->exists($filePath)) {
            $filesystem->remove($filePath);
        }
        $content->setFilename(null);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_home_content_edit', [
            'content' => $content->getId(),

        ]);
    }

    #[Route('/toggle/{content}', name: 'admin_content_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function toggle(
        Request $request,
        ContentToggleProvider $provider,
        ContentToggleProcessor $processor,
        Content $content,
        ActionDirectHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $content,
            $provider,
            $processor
        );
    }
}
