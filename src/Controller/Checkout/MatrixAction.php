<?php

namespace App\Controller\Checkout;

use App\Checkout\MatrixOverview\OverviewGenerator;
use App\Repository\BorrowerRepositoryInterface;
use App\Security\Voter\CheckoutVoter;
use DateTimeImmutable;
use SchulIT\CommonBundle\Helper\DateHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MatrixAction extends AbstractController {

    public function __construct(
        private readonly BorrowerRepositoryInterface $borrowerRepository,
        private readonly OverviewGenerator $matrixOverviewGenerator,
        private readonly DateHelper $dateHelper
    ) {

    }

    #[Route('/checkout/matrix', name: 'matrix')]
    #[IsGranted(CheckoutVoter::SHOW_ANY)]
    public function __invoke(
        #[MapQueryParameter(name: 'grade', filter: FILTER_DEFAULT, flags: FILTER_FLAG_EMPTY_STRING_NULL | FILTER_NULL_ON_FAILURE)] string|null $grade = null,
    ): Response {
        $overview = null;

        if($grade !== null) {
            $borrowers = $this->borrowerRepository->findAllByGrade($grade);
            $overview = $this->matrixOverviewGenerator->generate($borrowers);
        }

        $grades = $this->borrowerRepository->findGrades();

        return $this->render('checkouts/matrix.html.twig', [
            'grades' => $grades,
            'grade' => $grade,
            'overview' => $overview,
            'today' => DateTimeImmutable::createFromMutable($this->dateHelper->getToday()),
        ]);
    }
}
