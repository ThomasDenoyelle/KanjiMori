<?php

namespace App\EventListener;

use App\Entity\Quiz;
use App\Entity\RefreshToken;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;

/**
 * Règles liées au cycle de vie d'un compte, valables pour le site comme pour l'API.
 */
#[AsEntityListener(event: Events::preUpdate, entity: User::class)]
#[AsEntityListener(event: Events::preRemove, entity: User::class)]
final class UserAccountListener
{
    /**
     * Un refresh token est lié à l'email, pas à l'id. Sans ce nettoyage, les anciens jetons
     * ouvriraient le compte de quelqu'un qui s'inscrirait plus tard avec cet email.
     * Changer de mot de passe déconnecte aussi les autres appareils.
     */
    public function preUpdate(User $user, PreUpdateEventArgs $event): void
    {
        if ($event->hasChangedField('email')) {
            $this->revokeTokens($event->getObjectManager(), $event->getOldValue('email'));
        } elseif ($event->hasChangedField('password')) {
            $this->revokeTokens($event->getObjectManager(), $user->getUserIdentifier());
        }
    }

    /**
     * Les quiz n'ont pas de relation inverse dans User : Doctrine ne les supprime pas tout seul,
     * et la base refusait donc de supprimer un auteur.
     */
    public function preRemove(User $user, PreRemoveEventArgs $event): void
    {
        $entityManager = $event->getObjectManager();

        foreach ($entityManager->getRepository(Quiz::class)->findBy(['author' => $user]) as $quiz) {
            $entityManager->remove($quiz);
        }

        $this->revokeTokens($entityManager, $user->getUserIdentifier());
    }

    private function revokeTokens(EntityManagerInterface $entityManager, string $username): void
    {
        $entityManager
            ->createQuery(sprintf('DELETE FROM %s token WHERE token.username = :username', RefreshToken::class))
            ->execute(['username' => $username]);
    }
}
