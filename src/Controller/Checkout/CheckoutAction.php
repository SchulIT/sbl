<?php

namespace App\Controller\Checkout;

use App\Checkout\BulkCheckoutRequest;
use App\Checkout\CheckoutManager;
use App\Form\BulkCheckoutRequestType;
use App\Http\HttpUtils;
use App\Security\Voter\CheckoutVoter;
use App\Student\Selector\StudentSelectorJsonGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class CheckoutAction extends AbstractController {
    public function __construct(
        private readonly CheckoutManager $checkoutManager,
        private readonly StudentSelectorJsonGenerator $studentSelectorJsonGenerator,
        private readonly HttpUtils $httpUtils,
        private readonly TranslatorInterface $translator
    ) {

    }

    #[Route('/bulk_checkout', name: 'checkout')]
    #[IsGranted(CheckoutVoter::CHECKOUT)]
    #[IsGranted(CheckoutVoter::SHOW_ANY)]
    public function __invoke(Request $request): Response {
        $checkout = new BulkCheckoutRequest();
        $checkout->copies = $this->httpUtils->parseCharacterSeparatedRequestParamAsIntArray($request, 'copies');
        $form = $this->createForm(BulkCheckoutRequestType::class, $checkout);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $result = $this->checkoutManager->bulkCheckout($checkout);
            $this->addFlash('success', $this->translator->trans('checkout.success', [
                '%count%' => $result->copies
            ]));

            return $this->redirectToRoute('show_borrower', [
                'uuid' => $checkout->borrower->getUuid()
            ]);
        }

        return $this->render('checkouts/bulk.html.twig', [
            'form' => $form->createView(),
            'grades' => $this->studentSelectorJsonGenerator->generateGrades(),
            'maximumNumberOfCopies' => XhrPreviewAction::MaxNumberOfCopies
        ]);
    }
}