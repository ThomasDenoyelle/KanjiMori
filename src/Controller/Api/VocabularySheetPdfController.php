<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Entity\VocabularySheet;
use App\Service\VocabularySheetPdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Même PDF que sur le site, mais accessible avec un JWT.
 */
final class VocabularySheetPdfController extends AbstractController
{
    #[Route('/api/vocabulary_sheets/{id}/pdf', name: 'api_vocabulary_sheet_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function __invoke(VocabularySheet $sheet, #[CurrentUser] User $user, VocabularySheetPdf $pdf): Response
    {
        if ($sheet->getAuthor() !== $user) {
            throw $this->createAccessDeniedException();
        }

        return $pdf->createResponse($sheet);
    }
}
