<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use App\Security\EmailVerifier;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Inscription par l'API : hache le mot de passe, puis envoie l'email de vérification comme sur le site.
 *
 * @implements ProcessorInterface<User, User>
 */
final readonly class UserRegistrationProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $processor,
        private UserPasswordHasherInterface $passwordHasher,
        private EmailVerifier $emailVerifier,
        private LoggerInterface $logger,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): User
    {
        $data->setEmail(trim($data->getEmail()));
        $data->setFirstname(trim($data->getFirstname()));
        $data->setLastname(trim($data->getLastname()));
        $data->setPassword($this->passwordHasher->hashPassword($data, $data->getPlainPassword()));
        $data->setPlainPassword(null);

        $user = $this->processor->process($data, $operation, $uriVariables, $context);

        try {
            $this->emailVerifier->sendVerificationEmail($user);
        } catch (\Throwable $e) {
            // Le compte existe déjà : une panne d'email ne doit pas faire échouer l'inscription.
            // L'email peut être renvoyé depuis le profil, sur le site.
            $this->logger->error('Verification email not sent: '.$e->getMessage());
        }

        return $user;
    }
}
