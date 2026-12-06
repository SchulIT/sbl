<?php

namespace App\Import\Borrower\Api;

use App\Entity\Borrower;
use App\Entity\BorrowerType;
use App\Import\Borrower\Api\Dto\ImportBorrowerRequest;
use App\Import\Borrower\Api\Dto\ImportResult;
use App\Repository\BorrowerRepositoryInterface;
use App\Repository\CheckoutRepositoryInterface;
use App\Utils\ArrayUtils;

readonly class JsonImporter {

    public function __construct(
        private BorrowerRepositoryInterface $repository,
        private CheckoutRepositoryInterface $checkoutRepository,
    ) {

    }

    public function import(ImportBorrowerRequest $request): ImportResult {
        $existingBorrowers = ArrayUtils::createArrayWithKeys(
            $this->repository->findExternalByType($request->type->toEntityType()),
            fn(Borrower $borrower): string => $borrower->getBarcodeId()
        );

        $toAdd = [ ];
        $toUpdate = [ ];
        $toRemove = [ ];

        $targetIds = [ ];

        foreach($request->borrowers as $borrowerToImport) {
            $barcodeId = $borrowerToImport->barcodeId;

            if(array_key_exists($barcodeId, $existingBorrowers)) {
                $borrower = $existingBorrowers[$barcodeId];
                $toUpdate[] = $borrower;
            } else {
                $borrower = new Borrower();
                $borrower->setBarcodeId($barcodeId);
                $toAdd[] = $borrower;
            }

            $targetIds[] = $barcodeId;

            $borrower->setType($request->type->toEntityType());
            $borrower->setFirstname($borrowerToImport->firstname);
            $borrower->setLastname($borrowerToImport->lastname);
            $borrower->setEmail($borrowerToImport->email);
            $borrower->setGrade($borrowerToImport->grade);
        }

        foreach($existingBorrowers as $id => $existingBorrower) {
            if(!in_array($id, $targetIds)) {
                $toRemove[] = $existingBorrower;
            }
        }

        $this->repository->beginTransaction();

        foreach($toAdd as $borrower) {
            $this->repository->persist($borrower);
        }

        foreach($toUpdate as $borrower) {
            $this->repository->persist($borrower);
        }

        /** @var Borrower $borrower */
        foreach($toRemove as $borrower) {
            if($borrower->getType() === BorrowerType::Student) {
                $borrower->setGrade('gelöscht');
                $this->repository->persist($borrower);
            }
        }

        $removed = [ ];
        $notRemoved = [ ];

        if($request->removeNonExisting === true) {
            /** @var Borrower $borrower */
            foreach($toRemove as $borrower) {
                if($this->checkoutRepository->hasActiveCheckouts($borrower)) {
                    $notRemoved[] = $borrower;
                } else {
                    $this->repository->remove($borrower);
                    $removed[] = $borrower;
                }
            }
        }

        $this->repository->commit();

        return new ImportResult(
            count($toAdd),
            count($toUpdate),
            count($removed),
            count($notRemoved)
        );
    }
}
