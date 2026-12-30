<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Corps de PATCH /api/vocabulary_sheets/{id}. Un champ absent (null) n'est pas modifié.
 */
final class VocabularySheetUpdateInput
{
    #[Groups(['sheet:write'])]
    #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public ?string $title = null;

    /**
     * Liste complète des mots : ceux qui n'y figurent plus sont supprimés.
     *
     * @var VocabularyItemInput[]|null
     */
    #[Groups(['sheet:write'])]
    #[Assert\Valid]
    public ?array $items = null;
}
