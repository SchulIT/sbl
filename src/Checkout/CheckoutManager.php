<?php

namespace App\Checkout;

use App\Entity\BookCopy;
use App\Entity\Borrower;
use App\Entity\Checkout;
use App\Repository\BookCopyRepositoryInterface;
use App\Repository\BorrowerRepositoryInterface;
use App\Repository\CheckoutRepositoryInterface;
use DateTime;

readonly class CheckoutManager {

    public function __construct(
        private CheckoutRepositoryInterface $repository,
        private BookCopyRepositoryInterface $bookCopyRepository,
        private CheckoutRepositoryInterface $checkoutRepository,
        private BorrowerRepositoryInterface $borrowerRepository,
    ) {

    }

    /**
     * @throws AmbiguousBorrowerException
     * @throws BorrowerNotFoundException
     */
    public function swap(BulkSwapRequest $request): SwapResult {
        // Check if all return copies checked out for the same borrower
        $copesToReturn = $this->bookCopyRepository->findAllByIds($request->returnCopies);
        $borrowerIds = $copesToReturn
            |> (fn($x) => array_map(fn(BookCopy $copy): ?int => $this->getCurrentBorrower($copy)?->getId(), $x))
            |> (fn($x) => array_filter($x, fn(?int $id): bool => $id !== null))
            |> array_unique(...)
            |> array_values(...)
        ;

        if(count($borrowerIds) !== 1) {
            throw new AmbiguousBorrowerException($borrowerIds);
        }

        $borrower = $this->borrowerRepository->findOneById($borrowerIds[0]);

        if($borrower === null) {
            throw new BorrowerNotFoundException($borrowerIds[0]);
        }

        $returnRequest = new BulkReturnRequest();
        $returnRequest->copies = $request->returnCopies;
        $returnRequest->comment = $request->comment;
        $returnRequest->canCheckout = $request->canCheckout;

        $returnResult = $this->bulkReturn($returnRequest);

        $checkoutRequest = new BulkCheckoutRequest();
        $checkoutRequest->copies = $request->checkoutCopies;
        $checkoutRequest->borrower = $borrower;

        $checkoutResult = $this->bulkCheckout($checkoutRequest);

        return new SwapResult(
            $borrower,
            $returnResult->copies,
            $checkoutResult->copies
        );
    }

    public function bulkCheckout(BulkCheckoutRequest $request): CheckoutResult {
        $copies = $this->bookCopyRepository->findAllByIds($request->copies);

        $count = 0;

        foreach($copies as $copy) {
            $result = $this->checkout($copy, $request->borrower);
            $count += $result->copies;
        }

        return new CheckoutResult($count);
    }

    public function checkout(BookCopy $copy, Borrower $borrower): CheckoutResult {
        if($copy->canCheckout() === false) {
            return new CheckoutResult(0);
        }

        /** @var Checkout|null $lastCheckout */
        $lastCheckout = $copy->getCheckouts()->first() ?? null;

        if($lastCheckout instanceof Checkout && $lastCheckout->getEnd() === null && $lastCheckout->getBorrower()->getId() === $borrower->getId()) {
            // no need for checkout
            return new CheckoutResult(0);
        }

        $this->return($copy);

        if($copy->isActivated() !== true) {
            $copy->setIsActivated(true);
            $this->bookCopyRepository->persist($copy);
        }

        $newCheckout = (new Checkout())
            ->setBookCopy($copy)
            ->setBorrower($borrower)
            ->setStart(new DateTime());

        $this->repository->persist($newCheckout);

        return new CheckoutResult(1);
    }

    public function bulkReturn(BulkReturnRequest $request): ReturnResult {
        $borrowers = [ ];
        $borrowersCount = [ ];

        $copies = $this->bookCopyRepository->findAllByIds($request->copies);

        $count = 0;

        foreach($copies as $copy) {
            $result = $this->return($copy, $request->canCheckout, $request->comment);
            $count += $result->copies;

            if($result->borrower === null) {
                continue;
            }

            $borrowers[$result->borrower->getId()] = $result->borrower;

            if(!isset($borrowersCount[$result->borrower->getId()])) {
                $borrowersCount[$result->borrower->getId()] = 0;
            }

            $borrowersCount[$result->borrower->getId()]++;
        }

        if(count($borrowersCount) !== 1) {
            return new ReturnResult(null, $count);
        }

        arsort($borrowersCount);
        $firstKey = array_key_first($borrowersCount);

        return new ReturnResult($borrowers[$firstKey] ?? null, $count);
    }

    public function return(BookCopy $copy, bool $canCheckout = true, string|null $comment = null): ReturnResult {
        /** @var Checkout|null $lastCheckout */
        $lastCheckout = $copy->getCheckouts()->first() ?? null;

        if($lastCheckout === null || $lastCheckout === false) {
            return new ReturnResult(null, 0);
        }

        $lastCheckout->setEnd(new DateTime());
        $this->repository->persist($lastCheckout);

        $bookCopy = $lastCheckout->getBookCopy();
        $bookCopy->setCanCheckout($canCheckout);
        $bookCopy->setComment($comment);
        $this->bookCopyRepository->persist($bookCopy);

        return new ReturnResult($lastCheckout->getBorrower(), 1);
    }

    public function getStatus(BookCopy $copy): CheckoutStatus {
        if($copy->canCheckout() === false) {
            return CheckoutStatus::NotAvailable;
        }

        if($copy->getCheckouts()->count() === 0) {
            return CheckoutStatus::Available;
        }

        $latestCheckout = $copy->getCheckouts()->first();

        if($latestCheckout === null) {
            return CheckoutStatus::Available;
        }

        if($latestCheckout->getEnd() === null) {
            return CheckoutStatus::CheckedOut;
        }

        return CheckoutStatus::Available;
    }

    public function getCurrentBorrower(BookCopy $copy): ?Borrower {
        $latestCheckout = $copy->getCheckouts()->first();

        if(!$latestCheckout instanceof Checkout) {
            return null;
        }

        if($latestCheckout->getEnd() !== null) {
            return null;
        }

        return $latestCheckout->getBorrower();
    }

    public function isCheckedOut(BookCopy $copy): bool {
        return $this->getStatus($copy) === CheckoutStatus::CheckedOut;
    }

    public function isAvailable(BookCopy $copy): bool {
        return $this->getStatus($copy) === CheckoutStatus::Available;
    }

    public function endAllActiveCheckoutsForBorrower(Borrower $borrower): void {
        foreach($this->checkoutRepository->findActiveByBorrower($borrower) as $checkout) {
            $checkout->setEnd(new DateTime());
            $checkout->setComment('Ausleihe beendet, da Entleiher gelöscht wurde');
            $this->repository->persist($checkout);

            $copy = $checkout->getBookCopy();
            $copy->setCanCheckout(false);
            $copy->setComment(sprintf('Buch wurde vor dem Löschen des Entleihers %s, %s (ID: %s) nicht zurückgegeben.', $borrower->getLastname(), $borrower->getFirstname(), $borrower->getBarcodeId()));
            $this->bookCopyRepository->persist($copy);
        }
    }
}