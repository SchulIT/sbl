<?php

namespace App\Controller\Checkout;

use App\Checkout\Bulk\BulkManager;
use App\Entity\Book;
use App\Repository\BookRepositoryInterface;
use App\Repository\BorrowerRepositoryInterface;
use App\Repository\CheckoutRepositoryInterface;
use App\Repository\PaginationQuery;
use App\Security\Voter\CheckoutVoter;
use DateTimeImmutable;
use SchulIT\CommonBundle\Helper\DateHelper;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IndexAction extends AbstractController {

    public function __construct(
        private readonly CheckoutRepositoryInterface $checkoutRepository,
        private readonly BorrowerRepositoryInterface $borrowerRepository,
        private readonly BookRepositoryInterface $bookRepository,
        private readonly DateHelper $dateHelper,
        private readonly BulkManager $bulkManager
    ) {

    }

    #[Route('/checkout', name: 'checkouts')]
    #[IsGranted(CheckoutVoter::CHECKOUT)]
    #[IsGranted(CheckoutVoter::RETURN)]
    #[IsGranted(CheckoutVoter::SHOW_ANY)]
    public function __invoke(
        #[MapQueryParameter] int $page = 1,
        #[MapQueryParameter] int $limit = 25,
        #[MapQueryParameter(name: 'book', filter: FILTER_DEFAULT, flags: FILTER_FLAG_EMPTY_STRING_NULL | FILTER_NULL_ON_FAILURE)] string|null $bookUuid = null,
        #[MapQueryParameter(name: 'grade', filter: FILTER_DEFAULT, flags: FILTER_FLAG_EMPTY_STRING_NULL | FILTER_NULL_ON_FAILURE)] string|null $grade = null,
        #[MapQueryParameter(name: 'all')] bool $includePastCheckouts = false,
        #[MapQueryParameter(name: 'overdue')] bool $onlyShowOverdue = false
    ): Response {
        if($onlyShowOverdue) {
            $includePastCheckouts = false;
        }

        $book = null;

        if(!empty($bookUuid)) {
            $book = $this->bookRepository->findOneByUuid($bookUuid);
        }

        $checkouts = $this->checkoutRepository->findPaginated(new PaginationQuery(page: $page, limit: $limit), $book, $grade, !$includePastCheckouts, $onlyShowOverdue ? DateTimeImmutable::createFromMutable($this->dateHelper->getToday()) : null);
        $grades = $this->borrowerRepository->findGrades();
        $books = $this->bookRepository->findAll();

        return $this->render('checkouts/index.html.twig', [
            'checkouts' => $checkouts,
            'book' => $book,
            'grade' => $grade,
            'grades' => $grades,
            'books' => $books,
            'all' => $includePastCheckouts,
            'overdue' => $onlyShowOverdue,
            'today' => DateTimeImmutable::createFromMutable($this->dateHelper->getToday()),
            'bulkActions' => $this->bulkManager->getActions(),
            'bulkCsrfTokenId' => BulkAction::CSRF_TOKEN_ID
        ]);
    }
}
