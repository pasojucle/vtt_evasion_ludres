<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionFormHandler;
use App\Core\Handler\ComponentStreamHandler;
use App\Entity\Content;
use App\Entity\ContentArticle;
use App\Form\Admin\ContentArticleType;
use App\State\ContentArticle\Processor\ContentArticleUpdateProcessor;
use App\State\ContentArticle\Provider\ContentArticleReadProvider;
use App\State\ContentArticle\Provider\ContentArticleUpdateProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/param/content-article', name: 'admin_content_article')]
class ContentArticleController extends AbstractController
{
    #[Route('/content/{content}', name: '_list', requirements:['content' => '\w+'], methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function articles(
        Request $request,
        ContentArticleReadProvider $provider,
        Content $content,
        ComponentStreamHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $provider,
            $content
        );
    }

    #[Route('/edit/{article}', name: '_edit', requirements:['article' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminContentArticleEdit(
        Request $request,
        ContentArticleUpdateProvider $provider,
        ContentArticleUpdateProcessor $processor,
        ContentArticle $article,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $article,
            $provider,
            $processor,
            ContentArticleType::class
        );
    }
}
