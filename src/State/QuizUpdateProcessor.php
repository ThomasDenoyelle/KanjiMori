<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\QuestionInput;
use App\Dto\QuizUpdateInput;
use App\Entity\Question;
use App\Entity\Quiz;
use App\Repository\QuizRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Modifie un quiz en gardant ses questions existantes, retrouvées par leur id.
 *
 * Sans ce processor, API Platform remplace toute la collection : chaque question change d'id,
 * ce qui casse les parties en cours et détache l'historique des réponses.
 *
 * @implements ProcessorInterface<QuizUpdateInput, Quiz>
 */
final readonly class QuizUpdateProcessor implements ProcessorInterface
{
    public function __construct(
        private QuizRepository $quizRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Quiz
    {
        // L'existence du quiz et son auteur ont déjà été vérifiés par l'opération (security)
        $quiz = $this->quizRepository->find($uriVariables['id']) ?? throw new NotFoundHttpException();

        if (null !== $data->title) {
            $quiz->setTitle(trim($data->title));
        }

        if (null !== $data->isPublic) {
            $quiz->setIsPublic($data->isPublic);
        }

        if (null !== $data->questions) {
            $this->updateQuestions($quiz, $data->questions);
        }

        $this->entityManager->flush();
        // Recharge la collection : après une suppression, ses clés ne se suivent plus
        // et le JSON contiendrait un objet au lieu d'une liste
        $this->entityManager->refresh($quiz);

        return $quiz;
    }

    /**
     * @param QuestionInput[] $inputs
     */
    private function updateQuestions(Quiz $quiz, array $inputs): void
    {
        // Les questions actuelles, rangées par id. À la fin, il ne reste que celles à supprimer.
        $remaining = [];
        foreach ($quiz->getQuestions() as $question) {
            $remaining[$question->getId()] = $question;
        }

        $added = [];
        foreach ($inputs as $input) {
            if (null === $input->id) {
                $question = new Question();
                $added[] = $question;
            } else {
                // Refuse aussi l'id d'une question d'un autre quiz, ou envoyé deux fois
                $question = $remaining[$input->id]
                    ?? throw new UnprocessableEntityHttpException(sprintf('La question %d ne fait pas partie de ce quiz.', $input->id));
                unset($remaining[$input->id]);
            }

            $question->setKanji(trim($input->kanji));
            $question->setReading(trim($input->reading));
            $question->setTranslation(trim($input->translation));
        }

        foreach ($remaining as $question) {
            $quiz->removeQuestion($question);
        }

        foreach ($added as $question) {
            $quiz->addQuestion($question);
        }
    }
}
