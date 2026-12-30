<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ApiService
{
    public function __construct(
        #[Autowire('%hono_api_key%')]
        private readonly string $apiKey,

        #[Autowire('%hono_api_url%')]
        private readonly string $apiUrl,

        private readonly HttpClientInterface $httpClientInterface,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Comme fetchVocabulary, mais renvoie une liste vide si le service ne répond pas.
     */
    public function analyseText(string $text): array
    {
        try {
            return $this->fetchVocabulary($text);
        } catch (ExceptionInterface) {
            return [];
        }
    }

    /**
     * Extrait les mots d'un texte japonais.
     *
     * @throws ExceptionInterface si le service ne répond pas ou renvoie une erreur
     */
    public function fetchVocabulary(string $text): array
    {
        try {
            $response = $this->httpClientInterface->request('POST', $this->apiUrl.'/generate', [
                'headers' => [
                    'X-API-KEY' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'text' => $text,
                ],
                // En secondes. L'appli attend 30 s : Symfony doit abandonner avant elle
                'max_duration' => 25,
            ]);

            return $response->toArray()['vocabulary'] ?? [];
        } catch (ExceptionInterface $e) {
            $this->logger?->error('Error while analyzing text: '.$e->getMessage());

            throw $e;
        }
    }
}
