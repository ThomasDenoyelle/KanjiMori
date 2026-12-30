<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Corps de PATCH /api/quizzes/{id}. Un champ absent (null) n'est pas modifié.
 */
final class QuizUpdateInput
{
    #[Groups(['quiz:write'])]
    #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public ?string $title = null;

    #[Groups(['quiz:write'])]
    public ?bool $isPublic = null;

    /**
     * Liste complète des questions : celles qui n'y figurent plus sont supprimées.
     *
     * @var QuestionInput[]|null
     */
    #[Groups(['quiz:write'])]
    #[Assert\Valid]
    #[Assert\Count(min: 1)]
    public ?array $questions = null;
}
