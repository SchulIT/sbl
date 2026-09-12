<?php

namespace App\Controller\Book;

use App\Book\AvailabilityReportGenerator;
use App\Repository\BookCopyRepositoryInterface;
use App\Repository\BookRepositoryInterface;
use App\Repository\PaginationQuery;
use App\Security\Voter\BookVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IndexAction extends AbstractController {
    public function __construct(private readonly BookRepositoryInterface $repository,
                                private readonly BookCopyRepositoryInterface $bookCopyRepository,
                                private readonly AvailabilityReportGenerator $availabilityReportHelper) {

    }

    #[Route('/book', name: 'books')]
    #[IsGranted(BookVoter::SHOW_ANY)]
    public function __invoke(
        #[MapQueryParameter] int $page = 1,
        #[MapQueryParameter] int $limit = 25,
        #[MapQueryParameter(name: 'q', filter: FILTER_DEFAULT, flags: FILTER_FLAG_EMPTY_STRING_NULL | FILTER_NULL_ON_FAILURE)] string|null $searchQuery = null,
    ): Response {
        $books = $this->repository->find(new PaginationQuery(page: $page, limit: $limit), $searchQuery);

        if(!empty($searchQuery) && count($books) === 1) {
            $book = array_first($books->getIterator()->getArrayCopy());

            return $this->redirectToRoute('show_book', [ 'uuid' => $book->getUuid() ]);
        }

        $reports = [ ];
        $activatedCounts = [ ];

        foreach($books as $book) {
            $reports[$book->getId()] = $this->availabilityReportHelper->generateReportForBook($book);
            $activatedCounts[$book->getId()] = $this->bookCopyRepository->countActivatedByBook($book);
        }

        return $this->render('books/index.html.twig', [
            'books' => $books,
            'query' => $searchQuery,
            'reports' => $reports,
            'activatedCounts' => $activatedCounts,
        ]);
    }
}