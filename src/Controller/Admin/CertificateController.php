<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionFormHandler;
use App\Entity\Member;
use App\Form\Admin\CertificateType;
use App\State\Certificate\Processor\AccompanyingAdultCertificateCreateProcessor;
use App\State\Certificate\Processor\MemberCertificateCreateProcessor;
use App\State\Certificate\Provider\AccompanyingAdultCertificateCreateProvider;
use App\State\Certificate\Provider\MemberCertificateCreateProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_')]
class CertificateController extends AbstractController
{
    public function __construct(
        private ParameterBagInterface $parameterBag
    ) {
    }

    #[Route('/admin/adherent/certificate/{member}', name: 'user_certificate', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminRegistrationCertificate(
        Request $request,
        MemberCertificateCreateProvider $provider,
        MemberCertificateCreateProcessor $processor,
        Member $member,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $member,
            $provider,
            $processor,
            CertificateType::class,
        );
    }

    #[Route('/admin/accompaganteur/certificate/{member}', name: 'user_accompanying_certificate', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminAccompanyingCertificate(
        Request $request,
        AccompanyingAdultCertificateCreateProvider $provider,
        AccompanyingAdultCertificateCreateProcessor $processor,
        Member $member,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $member,
            $provider,
            $processor,
            CertificateType::class,
        );
    }
}
