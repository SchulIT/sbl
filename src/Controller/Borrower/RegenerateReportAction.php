<?php

namespace App\Controller\Borrower;

use App\Borrower\Scheduler\GenerateBorrowerReportsTask;
use App\Security\Voter\BorrowerVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Scheduler\Messenger\ServiceCallMessage;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Throwable;

#[AsController]
class RegenerateReportAction extends AbstractController {

    public const string CsrfTokenId = 'borrower_report';

    #[Route('/borrower/report/regenerate', name: 'regenerate_borrower_report', methods: ['POST'])]
    #[IsGranted(BorrowerVoter::SHOW_ANY)]
    public function __invoke(
        MessageBusInterface $messageBus,
        Request $request
    ): RedirectResponse {
        if(!$this->isCsrfTokenValid(self::CsrfTokenId, $request->request->get('_csrf_token'))) {
            $this->addFlash('error', 'CSRF-Token ungültig.');
        }

        try {
            $messageBus->dispatch(new ServiceCallMessage(GenerateBorrowerReportsTask::class));
            $this->addFlash('success', 'borrowers.regenerate_borrower_report.success');
        } catch (Throwable $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('borrowers');
    }
}