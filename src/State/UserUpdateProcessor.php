<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Dto\UserUpdateInput;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * Modifie son propre compte. L'email et le mot de passe donnent accès au compte :
 * il faut le mot de passe actuel pour les changer, même avec une session ouverte.
 *
 * @implements ProcessorInterface<UserUpdateInput, User>
 */
final readonly class UserUpdateProcessor implements ProcessorInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): User
    {
        // L'opération a déjà vérifié que c'est bien son propre compte (security)
        $user = $this->userRepository->find($uriVariables['id']) ?? throw new NotFoundHttpException();

        $email = null === $data->email ? $user->getEmail() : trim($data->email);
        $hasNewEmail = $email !== $user->getEmail();

        if (($hasNewEmail || null !== $data->plainPassword)
            && !$this->passwordHasher->isPasswordValid($user, $data->currentPassword ?? '')) {
            throw $this->violation('currentPassword', 'Le mot de passe actuel est incorrect.');
        }

        if ($hasNewEmail && null !== $this->userRepository->findOneBy(['email' => $email])) {
            throw $this->violation('email', 'Un compte existe déjà avec cet email.');
        }

        $user->setEmail($email);

        if (null !== $data->firstname) {
            $user->setFirstname(trim($data->firstname));
        }

        if (null !== $data->lastname) {
            $user->setLastname(trim($data->lastname));
        }

        if (null !== $data->plainPassword) {
            $user->setPassword($this->passwordHasher->hashPassword($user, $data->plainPassword));
        }

        $this->entityManager->flush();

        return $user;
    }

    private function violation(string $field, string $message): ValidationException
    {
        return new ValidationException(new ConstraintViolationList([
            new ConstraintViolation($message, null, [], null, $field, null),
        ]));
    }
}
