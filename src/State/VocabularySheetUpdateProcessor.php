<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\VocabularyItemInput;
use App\Dto\VocabularySheetUpdateInput;
use App\Entity\VocabularyItem;
use App\Entity\VocabularySheet;
use App\Repository\VocabularySheetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Modifie une fiche en gardant ses mots existants, retrouvés par leur id (même principe que QuizUpdateProcessor).
 *
 * @implements ProcessorInterface<VocabularySheetUpdateInput, VocabularySheet>
 */
final readonly class VocabularySheetUpdateProcessor implements ProcessorInterface
{
    public function __construct(
        private VocabularySheetRepository $vocabularySheetRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): VocabularySheet
    {
        // L'existence de la fiche et son auteur ont déjà été vérifiés par l'opération (security)
        $sheet = $this->vocabularySheetRepository->find($uriVariables['id']) ?? throw new NotFoundHttpException();

        if (null !== $data->title) {
            $sheet->setTitle(trim($data->title));
        }

        if (null !== $data->items) {
            $this->updateItems($sheet, $data->items);
        }

        $this->entityManager->flush();
        // Recharge la collection : après une suppression, ses clés ne se suivent plus
        // et le JSON contiendrait un objet au lieu d'une liste
        $this->entityManager->refresh($sheet);

        return $sheet;
    }

    /**
     * @param VocabularyItemInput[] $inputs
     */
    private function updateItems(VocabularySheet $sheet, array $inputs): void
    {
        // Les mots actuels, rangés par id. À la fin, il ne reste que ceux à supprimer.
        $remaining = [];
        foreach ($sheet->getItems() as $item) {
            $remaining[$item->getId()] = $item;
        }

        $added = [];
        foreach ($inputs as $input) {
            if (null === $input->id) {
                $item = new VocabularyItem();
                $added[] = $item;
            } else {
                // Refuse aussi l'id d'un mot d'une autre fiche, ou envoyé deux fois
                $item = $remaining[$input->id]
                    ?? throw new UnprocessableEntityHttpException(sprintf('Le mot %d ne fait pas partie de cette fiche.', $input->id));
                unset($remaining[$input->id]);
            }

            $item->setKanji($input->kanji);
            $item->setReading($input->reading);
            $item->setTranslation($input->translation);
        }

        foreach ($remaining as $item) {
            $sheet->removeItem($item);
        }

        foreach ($added as $item) {
            $sheet->addItem($item);
        }
    }
}
