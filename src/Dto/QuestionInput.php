<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une question envoyée lors de la modification d'un quiz (voir QuizUpdateInput).
 */
final class QuestionInput
{
    /** Id de la question à modifier. Null pour une nouvelle question. */
    #[Groups(['quiz:write'])]
    public ?int $id = null;

    #[Groups(['quiz:write'])]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public ?string $kanji = null;

    #[Groups(['quiz:write'])]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public ?string $reading = null;

    #[Groups(['quiz:write'])]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public ?string $translation = null;
}
