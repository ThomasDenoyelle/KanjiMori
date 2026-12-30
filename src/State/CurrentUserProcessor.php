<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Folder;
use App\Entity\Quiz;
use App\Entity\QuizAttempt;
use App\Entity\VocabularySheet;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class CurrentUserProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private ProcessorInterface $processor,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ('POST' === $operation->getMethod()) {
            if ($data instanceof Quiz || $data instanceof Folder || $data instanceof QuizAttempt || $data instanceof VocabularySheet) {
                $data->setAuthor($this->security->getUser());
            }
        }

        // Comme sur le site : un sous-dossier a toujours la visibilité de son parent
        if ($data instanceof Folder && null !== $data->getParent()) {
            $data->setIsPublic((bool) $data->getParent()->isPublic());
        }

        return $this->processor->process($data, $operation, $uriVariables, $context);
    }
}
