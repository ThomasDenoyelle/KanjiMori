<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Folder;
use App\Entity\Quiz;
use App\Entity\QuizAttempt;
use App\Entity\VocabularySheet;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class CurrentUserExtension implements QueryCollectionExtensionInterface
{
    public function __construct(private Security $security)
    {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $user = $this->security->getUser();
        if (!$user) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];

        if (QuizAttempt::class === $resourceClass || VocabularySheet::class === $resourceClass) {
            $queryBuilder
                ->andWhere(sprintf('%s.author = :current_user', $rootAlias))
                ->setParameter('current_user', $user);
        }

        if (Quiz::class === $resourceClass) {
            $queryBuilder
                ->andWhere(sprintf('(%s.author = :current_user OR %s.isPublic = true)', $rootAlias, $rootAlias))
                ->setParameter('current_user', $user);
        }

        if (Folder::class === $resourceClass) {
            $queryBuilder
                ->andWhere(sprintf(
                    '(%s.author = :current_user OR %s.isPublic = true OR :current_user MEMBER OF %s.members)',
                    $rootAlias, $rootAlias, $rootAlias
                ))
                ->setParameter('current_user', $user);
        }
    }
}
