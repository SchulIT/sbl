<?php

namespace App\Controller\Swap;

use App\Checkout\AmbiguousBorrowerException;
use App\Checkout\BorrowerNotFoundException;
use App\Checkout\BulkSwapRequest;
use App\Checkout\CheckoutManager;
use App\Controller\Checkout\XhrPreviewAction;
use App\Form\BulkSwapRequestType;
use App\Security\Voter\CheckoutVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class BulkSwapAction extends AbstractController {

    public function __construct(
        private readonly CheckoutManager $checkoutManager,
        private readonly TranslatorInterface $translator
    ) {

    }

    #[Route('/swap', name: 'swap')]
    #[IsGranted(CheckoutVoter::CHECKOUT)]
    #[IsGranted(CheckoutVoter::RETURN)]
    public function __invoke(
        Request $request,

    ): Response {
        $swap = new BulkSwapRequest();

        $form = $this->createForm(BulkSwapRequestType::class, $swap);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            try {

            $result = $this->checkoutManager->swap($swap);

            $this->addFlash('success', $this->translator->trans('swap.success', [
                '%return%' => $result->returnedCopies,
                '%checkedout%' => $result->checkedOutCopies,
            ]));

            return $this->redirectToRoute('show_borrower', [
                'uuid' => $result->borrower->getUuid()
            ]);
            } catch (AmbiguousBorrowerException) {
                $this->addFlash('error', 'swap.errors.borrower_ambiguous');
            } catch (BorrowerNotFoundException) {
                $this->addFlash('error', 'swap.errors.borrower_not_found');
            }
        }

        return $this->render('swap/bulk.html.twig', [
            'form' => $form->createView(),
            'maximumNumberOfCopies' => XhrPreviewAction::MaxNumberOfCopies
        ]);
    }
}