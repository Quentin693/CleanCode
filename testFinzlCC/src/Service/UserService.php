<?php

namespace App\Service;

use App\Entity\User;
use App\Exception\UserException;
use App\Repository\UserRepository;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {
    }

    /**
     * Create a new user
     * 
     * @throws UserException
     */
    public function createUser(string $name, string $email): User
    {
        // Check if email already exists
        $existingUser = $this->userRepository->findByEmail($email);
        if ($existingUser) {
            throw new UserException('A user with this email already exists.');
        }

        $user = new User($name, $email);
        $this->userRepository->save($user, true);

        return $user;
    }

    public function getAllUsers(): array
    {
        return $this->userRepository->findAll();
    }

    public function getUserById(int $id): ?User
    {
        return $this->userRepository->find($id);
    }

    public function getUserByEmail(string $email): ?User
    {
        return $this->userRepository->findByEmail($email);
    }

    public function getUsersWithOverdueBooks(int $maxDaysAllowed = 14): array
    {
        return $this->userRepository->findUsersWithOverdueBooks($maxDaysAllowed);
    }

    public function getUsersWithBorrowedBooks(): array
    {
        return $this->userRepository->findUsersWithBorrowedBooks();
    }
}

