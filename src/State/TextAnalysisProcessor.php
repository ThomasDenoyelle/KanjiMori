<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\TextAnalysis;
use App\Service\ApiService;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Transmet le texte au microservice d'analyse. L'appli mobile ne l'appelle jamais directement :
 * sa clé d'API doit rester sur le serveur.
 *
 * @implements ProcessorInterface<TextAnalysis, TextAnalysis>
 */
final readonly class TextAnalysisProcessor implements ProcessorInterface
{
    // Taille des colonnes en base
    private const int MAX_LENGTH = 255;

    public function __construct(private ApiService $apiService)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): TextAnalysis
    {
        try {
            $vocabulary = $this->apiService->fetchVocabulary(trim($data->text));
        } catch (ExceptionInterface $e) {
            // Service éteint ou en erreur : à distinguer d'un texte sans aucun mot
            throw new ServiceUnavailableHttpException(null, "Le service d'analyse ne répond pas.", $e);
        }

        $data->words = array_map(fn (array $word): array => [
            'kanji' => $this->clean($word['kanji'] ?? null),
            'reading' => $this->clean($word['reading'] ?? null),
            'translation' => $this->clean($word['translation'] ?? null),
        ], array_values($vocabulary));

        return $data;
    }

    private function clean(?string $value): string
    {
        return mb_substr(trim($value ?? ''), 0, self::MAX_LENGTH);
    }
}
