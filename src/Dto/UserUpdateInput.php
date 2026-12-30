<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Corps de PATCH /api/users/{id}. Un champ absent (null) n'est pas modifié.
 */
final class UserUpdateInput
{
    #[Groups(['user:write'])]
    #[Assert\NotBlank(allowNull: true, normalizer: 'trim', message: 'Le prénom est obligatoire.')]
    #[Assert\Length(max: 255)]
    public ?string $firstname = null;

    #[Groups(['user:write'])]
    #[Assert\NotBlank(allowNull: true, normalizer: 'trim', message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 255)]
    public ?string $lastname = null;

    #[Groups(['user:write'])]
    #[Assert\NotBlank(allowNull: true, normalizer: 'trim', message: 'L\'email est obligatoire.')]
    #[Assert\Email(message: 'Cet email n\'est pas valide.')]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    /** Nouveau mot de passe. */
    #[Groups(['user:write'])]
    #[Assert\Length(min: 8, max: 4096, minMessage: 'Le mot de passe doit faire au moins {{ limit }} caractères.')]
    public ?string $plainPassword = null;

    /** Obligatoire pour changer l'email ou le mot de passe (vérifié dans UserUpdateProcessor). */
    #[Groups(['user:write'])]
    public ?string $currentPassword = null;
}
