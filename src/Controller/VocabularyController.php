<?php

namespace App\Controller;

use App\Entity\Question;
use App\Entity\Quiz;
use App\Entity\User;
use App\Entity\VocabularyItem;
use App\Entity\VocabularySheet;
use App\Form\VocabularySheetType;
use App\Repository\VocabularySheetRepository;
use App\Service\ApiService;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class VocabularyController extends AbstractController
{
    #[Route('/my-library/vocabulary', name: 'library_vocabulary_list')]
    public function myVocabulary(#[CurrentUser] User $user, VocabularySheetRepository $vocabularySheetRepository): Response
    {
        $vocabularySheetList = $vocabularySheetRepository->findBy(['author' => $user]);

        return $this->render('vocabulary/library_list.html.twig', [
            'vocabularySheetList' => $vocabularySheetList,
        ]);
    }

    #[Route('/my-library/vocabulary/new', name: 'library_vocabulary_new')]
    public function new(#[CurrentUser] User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $vocabularySheet = new VocabularySheet();
        $vocabularySheet->setAuthor($user);
        $form = $this->createForm(VocabularySheetType::class, $vocabularySheet);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($vocabularySheet);
            $entityManager->flush();

            return $this->redirectToRoute('library_vocabulary_list');
        }

        return $this->render('vocabulary/form.html.twig', [
            'form' => $form,
            'sheet' => $vocabularySheet,
            'isNew' => true,
        ]);
    }

    #[Route('/my-library/vocabulary/generate', name: 'library_vocabulary_generate', methods: ['POST'])]
    public function generate(
        Request $request,
        ApiService $apiService,
        EntityManagerInterface $em,
        #[CurrentUser] User $user,
    ): Response {
        $text = (string) $request->request->get('japanese_text', '');
        $title = (string) $request->request->get('sheet_title', 'Nouvelle fiche');

        if (empty(trim($text))) {
            $this->addFlash('danger', 'Veuillez renseigner un texte en japonais.');

            return $this->redirectToRoute('library_vocabulary_list');
        }

        $vocabulary = $apiService->analyseText($text);

        $sheet = new VocabularySheet();
        $sheet->setAuthor($user);
        $sheet->setTitle($title);

        foreach ($vocabulary as $itemData) {
            $item = new VocabularyItem();
            $item->setKanji($itemData['kanji'] ?? '');
            $item->setReading($itemData['reading'] ?? '');
            $item->setTranslation($itemData['translation'] ?? '');
            $sheet->addItem($item);
        }

        $form = $this->createForm(VocabularySheetType::class, $sheet, [
            'action' => $this->generateUrl('library_vocabulary_new'),
        ]);

        return $this->render('vocabulary/form.html.twig', [
            'form' => $form,
            'sheet' => $sheet,
            'isNew' => true,
        ]);
    }

    #[Route('/my-library/vocabulary/{vocabularySheet}/update', name: 'library_vocabulary_update', requirements: ['vocabularySheet' => '\d+'])]
    public function update(#[CurrentUser] User $user, Request $request, EntityManagerInterface $entityManager, ?VocabularySheet $vocabularySheet): Response
    {
        if (!$vocabularySheet) {
            $this->addFlash('error', 'Fiche non trouvée.');

            return $this->redirectToRoute('library_vocabulary_list');
        }

        if ($vocabularySheet->getAuthor() !== $user) {
            $this->addFlash('error', "Vous n'avez pas la permission de modifier cette fiche.");

            return $this->redirectToRoute('library_vocabulary_list');
        }

        $form = $this->createForm(VocabularySheetType::class, $vocabularySheet);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('library_vocabulary_list');
        }

        return $this->render('vocabulary/form.html.twig', [
            'form' => $form,
            'sheet' => $vocabularySheet,
            'isNew' => false,
        ]);
    }

    #[Route('/my-library/vocabulary/{vocabularySheet}/delete', name: 'library_vocabulary_delete', requirements: ['vocabularySheet' => '\d+'], methods: ['POST'])]
    public function delete(#[CurrentUser] User $user, Request $request, EntityManagerInterface $entityManager, ?VocabularySheet $vocabularySheet): Response
    {
        if (!$vocabularySheet) {
            $this->addFlash('error', 'Fiche non trouvée.');

            return $this->redirectToRoute('library_vocabulary_list');
        }

        if ($vocabularySheet->getAuthor() !== $user) {
            $this->addFlash('error', "Vous n'avez pas la permission de modifier cette fiche.");

            return $this->redirectToRoute('library_vocabulary_list');
        }

        if ($this->isCsrfTokenValid('delete_vocabulary_sheet_'.$vocabularySheet->getId(), $request->request->get('_token'))) {
            $entityManager->remove($vocabularySheet);
            $entityManager->flush();
            $this->addFlash('success', 'Fiche supprimée avec succès.');
        } else {
            $this->addFlash('error', "Erreur lors de la suppression. La fiche n'a pas été supprimée.");
        }

        return $this->redirectToRoute('library_vocabulary_list');
    }

    #[Route('/my-library/vocabulary/{vocabularySheet}/show', name: 'library_vocabulary_show', requirements: ['vocabularySheet' => '\d+'])]
    public function show(#[CurrentUser] User $user, ?VocabularySheet $vocabularySheet): Response
    {
        if (!$vocabularySheet) {
            $this->addFlash('error', 'Fiche non trouvée.');

            return $this->redirectToRoute('library_vocabulary_list');
        }

        if ($vocabularySheet->getAuthor() !== $user) {
            $this->addFlash('error', "Vous n'avez pas la permission de modifier cette fiche.");

            return $this->redirectToRoute('library_vocabulary_list');
        }

        return $this->render('vocabulary/show.html.twig', [
            'vocabularySheet' => $vocabularySheet,
        ]);
    }

    #[Route('/my-library/vocabulary/{vocabularySheet}/export-pdf', name: 'library_vocabulary_export_pdf', requirements: ['vocabularySheet' => '\d+'])]
    public function exportPdf(#[CurrentUser] User $user, ?VocabularySheet $vocabularySheet): Response
    {
        if (!$vocabularySheet) {
            $this->addFlash('error', 'Fiche non trouvée.');

            return $this->redirectToRoute('library_vocabulary_list');
        }

        if ($vocabularySheet->getAuthor() !== $user) {
            $this->addFlash('error', "Vous n'avez pas la permission de modifier cette fiche.");

            return $this->redirectToRoute('library_vocabulary_list');
        }

        $projectPath = $this->getParameter('kernel.project_dir');
        $fontPath = $projectPath.'/public/fonts';
        $cachePath = $projectPath.'/var/dompdf';

        if (!is_dir($cachePath)) {
            mkdir($cachePath, 0775, true);
        }

        $html = $this->renderView('vocabulary/export_pdf.html.twig', [
            'vocabularySheet' => $vocabularySheet,
            'fontPath' => $fontPath,
            'cachePath' => $cachePath,
        ]);

        $options = new Options();
        $options->setIsRemoteEnabled(true);
        $options->setChroot($this->getParameter('kernel.project_dir').'/public/fonts');
        $options->setDefaultFont('NotoSansJP-Regular');
        $options->setIsFontSubsettingEnabled(true);
        $options->setFontDir($cachePath);
        $options->setFontCache($cachePath);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response($dompdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="vocabulary_sheet_'.$vocabularySheet->getTitle().'.pdf"']);
    }

    #[Route('/my-library/vocabulary/{vocabularySheet}/convert-to-quiz', name: 'library_vocabulary_convert_to_quiz', requirements: ['vocabularySheet' => '\d+'])]
    public function convertToQuiz(#[CurrentUser] User $user, ?VocabularySheet $vocabularySheet, EntityManagerInterface $entityManager): Response
    {
        if (!$vocabularySheet) {
            $this->addFlash('error', 'Fiche non trouvée.');

            return $this->redirectToRoute('library_vocabulary_list');
        }

        if ($vocabularySheet->getAuthor() !== $user) {
            $this->addFlash('error', "Vous n'avez pas la permission de modifier cette fiche.");

            return $this->redirectToRoute('library_vocabulary_list');
        }

        $quiz = new Quiz();
        $quiz->setAuthor($user);
        $quiz->setTitle($vocabularySheet->getTitle());

        foreach ($vocabularySheet->getItems() as $item) {
            if (null === $item->getKanji() && null === $item->getReading() && null === $item->getTranslation()) {
                $this->addFlash('warning', 'La fiche contient des éléments vides. Veuillez les remplir avant de convertir en quiz.');

                return $this->redirectToRoute('library_vocabulary_list');
            }
            $question = new Question();
            $question->setKanji($item->getKanji());
            $question->setReading($item->getReading());
            $question->setTranslation($item->getTranslation());
            $quiz->addQuestion($question);
        }

        $entityManager->persist($quiz);
        $entityManager->flush();
        $this->addFlash('success', 'La fiche a été convertie en quiz avec succès. Vous pouvez maintenant modifier votre quiz.');

        return $this->redirectToRoute('library_quiz_update', ['quiz' => $quiz->getId()]);
    }
}
