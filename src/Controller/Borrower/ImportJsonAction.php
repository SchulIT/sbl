<?php

namespace App\Controller\Borrower;

use App\Import\Borrower\Api\Dto\ImportBorrowerRequest;
use App\Import\Borrower\Api\Dto\ImportResult;
use App\Import\Borrower\Api\JsonImporter;
use OpenApi\Spec as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class ImportJsonAction extends AbstractController {

    #[Route('/api/import/borrowers', name: 'api_import_borrowers', methods: ['POST'])]
    #[OA\Response(
        response: 200,
        description: 'Liefert das Import-Ergebnis.',
        content: new OA\Schema(type: ImportResult::class)
    )]
    #[OA\RequestBody]
    public function __invoke(
        #[MapRequestPayload] ImportBorrowerRequest $request,
        JsonImporter $importer
    ): JsonResponse {
        $result = $importer->import($request);
        return $this->json($result);
    }
}
