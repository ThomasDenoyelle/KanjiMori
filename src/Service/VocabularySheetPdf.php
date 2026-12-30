<?php

namespace App\Service;

use App\Entity\VocabularySheet;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Exporte une fiche en PDF, pour le site et pour l'appli mobile.
 */
final readonly class VocabularySheetPdf
{
    public function __construct(
        private Environment $twig,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    public function createResponse(VocabularySheet $sheet): Response
    {
        // « / », « \ » et « % » sont interdits dans l'en-tête, et le nom de secours doit être en ASCII
        $name = 'vocabulary_sheet_'.str_replace(['/', '\\', '%'], '-', $sheet->getTitle()).'.pdf';

        return new Response($this->render($sheet), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $name,
                'vocabulary_sheet_'.$sheet->getId().'.pdf',
            ),
        ]);
    }

    private function render(VocabularySheet $sheet): string
    {
        $fontPath = $this->projectDir.'/public/fonts';
        $cachePath = $this->projectDir.'/var/dompdf';

        if (!is_dir($cachePath)) {
            mkdir($cachePath, 0775, true);
        }

        $options = new Options();
        $options->setIsRemoteEnabled(true);
        $options->setChroot($fontPath);
        $options->setDefaultFont('NotoSansJP-Regular');
        $options->setIsFontSubsettingEnabled(true);
        $options->setFontDir($cachePath);
        $options->setFontCache($cachePath);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->twig->render('vocabulary/export_pdf.html.twig', [
            'vocabularySheet' => $sheet,
            'fontPath' => $fontPath,
            'cachePath' => $cachePath,
        ]));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
