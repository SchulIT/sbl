<?php

namespace App\Controller\Return;

use App\Checkout\BulkReturnRequest;
use App\Checkout\CheckoutManager;
use App\Entity\BookCopy;
use App\Form\BulkReturnRequestType;
use App\Http\HttpUtils;
use App\Repository\BookCopyRepositoryInterface;
use App\Security\Voter\CheckoutVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class BulkReturnAction extends AbstractController {

    public function __construct(
        private readonly CheckoutManager $checkoutManager,
        private readonly HttpUtils $httpUtils,
        private readonly BookCopyRepositoryInterface $bookCopyRepository
    ) {

    }


    #[Route('/bulk_return', name: 'return')]
    public function __invoke(
        Request $request,
        TranslatorInterface $translator
    ): Response {
        $this->denyAccessUnlessGranted(CheckoutVoter::RETURN);

        $return = new BulkReturnRequest();
        $return->copies = $this->httpUtils->parseCharacterSeparatedRequestParamAsIntArray($request, 'copies');

        $form = $this->createForm(BulkReturnRequestType::class, $return);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $result = $this->checkoutManager->bulkReturn($return);

            $this->addFlash('success', $translator->trans('return.success', [
                '%count%' => $result->copies
            ]));

            if($result->borrower === null) {
                return $this->redirectToRoute('return');
            }

            return $this->redirectToRoute('show_borrower', [
                'uuid' => $result->borrower->getUuid()
            ]);
        }

        return $this->render('returns/bulk.html.twig', [
            'form' => $form->createView(),
            'maximumNumberOfCopies' => XhrPreviewAction::MaxNumberOfCopies
        ]);
    }
}