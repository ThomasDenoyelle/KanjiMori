<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un mot envoyé lors de la modification d'une fiche (voir VocabularySheetUpdateInput).
 */
final class VocabularyItemInput
{
    /** Id du mot à modifier. Null pour un nouveau mot. */
    #[Groups(['sheet:write'])]
    public ?int $id = null;

    #[Groups(['sheet:write'])]
    #[Assert\Length(max: 255)]
    public ?string $kanji = null;

    #[Groups(['sheet:write'])]
    #[Assert\Length(max: 255)]
    public ?string $reading = null;

    #[Groups(['sheet:write'])]
    #[Assert\Length(max: 255)]
    public ?string $translation = null;
}
