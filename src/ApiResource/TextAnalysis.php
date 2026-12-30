<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\TextAnalysisProcessor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Extrait le vocabulaire d'un texte japonais. Rien n'est enregistré :
 * l'appli s'en sert pour préremplir un quiz ou une fiche.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/text_analyses',
            status: 200,
            security: "is_granted('ROLE_USER')",
            processor: TextAnalysisProcessor::class,
        ),
    ],
)]
final class TextAnalysis
{
    #[ApiProperty(readable: false)]
    #[Assert\NotBlank(message: 'Colle un texte en japonais.', normalizer: 'trim')]
    #[Assert\Length(max: 2000, maxMessage: 'Le texte est trop long ({{ limit }} caractères maximum).')]
    public ?string $text = null;

    /**
     * @var list<array{kanji: string, reading: string, translation: string}>
     */
    #[ApiProperty(writable: false)]
    public array $words = [];
}
