<?php

namespace App\Controller\Activation;

use App\Activation\Activator;
use App\Activation\BulkActivationRequest;
use App\Activation\BulkActivationRequestType;
use App\Http\HttpUtils;
use App\Security\Voter\BookCopyVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class BulkActivateActionController extends AbstractController {

    public function __construct(
        private readonly Activator $activator,
        private readonly TranslatorInterface $translator,
        private readonly HttpUtils $httpUtils,
    ) {

    }

    #[Route('/activation', name: 'bulk_activate')]
    #[IsGranted(BookCopyVoter::ACTIVATE)]
    public function __invoke(
        Request $request
    ): Response {
        $activationRequest = new BulkActivationRequest();
        $activationRequest->copies = $this->httpUtils->parseCharacterSeparatedRequestParamAsIntArray($request, 'copies');
        $form = $this->createForm(BulkActivationRequestType::class, $activationRequest);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $count = $this->activator->bulkActivate($activationRequest);
            $this->addFlash(
                'success',
                $this->translator->trans('activation.success', ['%count%' => $count])
            );

            return $this->redirectToRoute('bulk_activate');
        }

        return $this->render('activation/bulk.html.twig', [
            'form' => $form->createView(),
            'maximumNumberOfCopies' => XhrPreviewAction::MaxNumberOfCopies
        ]);
    }
}
